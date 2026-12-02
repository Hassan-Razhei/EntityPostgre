       OR NOT EXISTS (SELECT 1 FROM users WHERE id = studio_locks.user_id);
    GET DIAGNOSTICS v_deleted_count = ROW_COUNT;
    RETURN v_deleted_count;
END;
$$ LANGUAGE plpgsql;

-- ====================================================================
-- جدول الصندوق الصادر لعمليات الشجرة الضخمة (Transactional Outbox for Large Trees)
-- ====================================================================
-- يضمن التسليم القطعي (Guaranteed Delivery) بنسبة 100% لعمليات الحذف والاسترجاع للأشجار التي تتجاوز 500 عقدة،
-- متفادياً قيود pg_notify (حد الـ 8000 بايت وخطر فقدان الرسائل اللحظية عند انقطاع الـ Worker).
CREATE TABLE pending_tree_operations (
    id BIGSERIAL PRIMARY KEY,
    entity_type VARCHAR(50) NOT NULL,
    entity_id UUID NOT NULL,
    root_path LTREE NOT NULL,
    operation VARCHAR(30) NOT NULL CHECK (operation IN ('soft_delete', 'restore', 'hard_delete')),
    deleted_at TIMESTAMP WITH TIME ZONE,
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'processing', 'completed', 'failed')),
    attempts INT NOT NULL DEFAULT 0,
    last_error TEXT,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    processed_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_pending_tree_ops ON pending_tree_operations(status, created_at) 
WHERE status = 'pending';

-- ====================================================================
-- دالة اشتقاق مفاتيح الأقفال الاستشارية 64-بت المحصنة من التصادم (64-bit Advisory Key)
-- ====================================================================
CREATE OR REPLACE FUNCTION fn_generate_entity_lock_key(p_namespace text, p_entity_id uuid)
RETURNS bigint AS $$
BEGIN
    -- تحويل أول 16 خانة ست عشرية من MD5 إلى bigint موقع؛ احتمال التصادم 50% يتطلب > 5 مليارات أصل
    RETURN ('x' || substr(md5(p_namespace || ':' || p_entity_id::text), 1, 16))::bit(64)::bigint;
END;
$$ LANGUAGE plpgsql IMMUTABLE PARALLEL SAFE;

-- ====================================================================
-- دالة التطبيع اللغوي العربي الصارمة (IMMUTABLE Text Normalization)
-- ====================================================================
-- تنبيه فيلولوجي دستوري: يُحظر تحويل التاء المربوطة (ة) إلى هاء (ه) في المتون المخزنة منعاً للالتباس الدلالي
-- (مثل: التمييز بين 'أُمّة' و 'أُمّه' وبين 'وجْه' و 'وجْهة')؛ بينما يُفوض توحيدها إلى معالجة استعلام البحث فقط عند اللزوم.
CREATE OR REPLACE FUNCTION normalize_arabic_text(input_text TEXT) RETURNS TEXT AS $$
SELECT regexp_replace(
         regexp_replace(
           regexp_replace(COALESCE($1, ''), '[ًٌٍَُِّْـ]', '', 'g'), -- تجريد التشكيل والتطويل
           '[إأآا]', 'ا', 'g'),                                      -- توحيد الألفات
         '[ىي]', 'ي', 'g');                                          -- توحيد الياء والألف المقصورة
$$ LANGUAGE SQL IMMUTABLE PARALLEL SAFE;

-- ====================================================================
-- دالة النقل الذري للعقد وتحديث الشجرة التابعة بالكامل (Subtree Path Migration)
-- ====================================================================
-- حل قطعي لمعضلة يتيم المسارات محصن بقفل 64-بت، وفحص ثلاثي للدورات المفرغة، وضبط الترتيب وحماية المسارات من الـ NULL
CREATE OR REPLACE FUNCTION move_content_node(
    p_node_id UUID, 
    p_new_parent_id UUID,
    p_new_order INTEGER DEFAULT NULL
) 
RETURNS VOID AS $$
DECLARE
    v_entity_id UUID;
    v_new_parent_entity_id UUID;
    v_old_path LTREE;
    v_new_parent_path LTREE;
    v_new_path LTREE;
    v_lock_key BIGINT;
    v_final_order INTEGER;
BEGIN
    -- 1. استخراج بيانات العقدة المنقولة مع قفل الصف لمنع التعديل المتزامن
    SELECT entity_id, path INTO v_entity_id, v_old_path 
    FROM content_nodes 
    WHERE id = p_node_id 
    FOR UPDATE;
    
    IF NOT FOUND THEN
        RAISE EXCEPTION 'العقدة المراد نقلها غير موجودة: %', p_node_id USING ERRCODE = 'P0002';
    END IF;

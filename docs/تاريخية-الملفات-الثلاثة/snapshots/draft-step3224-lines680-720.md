    
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE,
    
    -- قيود التحقق الصارمة على مستوى قاعدة البيانات (CHECK Constraints)
    CONSTRAINT chk_folio_number CHECK (folio_number IS NULL OR folio_number > 0),
    CONSTRAINT chk_page_number CHECK (page_number IS NULL OR page_number > 0),
    CONSTRAINT chk_folio_side CHECK (folio_side IS NULL OR folio_side IN ('a', 'b', 'recto', 'verso')),
    CONSTRAINT chk_time_range CHECK (start_ms IS NULL OR end_ms IS NULL OR start_ms <= end_ms)
);

CREATE INDEX idx_content_nodes_entity ON content_nodes(entity_type, entity_id);
CREATE INDEX idx_content_nodes_parent ON content_nodes(parent_id, "order");
CREATE INDEX idx_content_nodes_path_gist ON content_nodes USING GIST (path);
CREATE INDEX idx_content_nodes_type ON content_nodes(entity_type, type);
CREATE INDEX idx_content_nodes_time ON content_nodes(entity_id, start_ms) WHERE start_ms IS NOT NULL;
CREATE INDEX idx_content_nodes_folio ON content_nodes(entity_id, folio_number, folio_side) WHERE folio_number IS NOT NULL;
CREATE INDEX idx_content_nodes_json_gin ON content_nodes USING GIN (content_json);
CREATE INDEX idx_content_nodes_metadata_gin ON content_nodes USING GIN (metadata);

-- ====================================================================
-- جدول أقفال الاستوديو السريع والمحمي من انتفاخ MVCC (Ephemeral Studio Locks)
-- ====================================================================
CREATE UNLOGGED TABLE studio_locks (
    node_id UUID PRIMARY KEY,
    user_id UUID NOT NULL, -- بدون FK صريح لامتناع قيود المفاتيح الأجنبية على جداول UNLOGGED في نواة PostgreSQL
    lock_token VARCHAR(100) NOT NULL,
    locked_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    expires_at TIMESTAMP WITH TIME ZONE NOT NULL
);

CREATE INDEX idx_studio_locks_expires ON studio_locks(expires_at);

-- دالة تنظيف الأقفال المنتهية واليتيمة دورياً لجدول studio_locks
CREATE OR REPLACE FUNCTION cleanup_orphaned_locks()
RETURNS INTEGER AS $$
DECLARE
    v_deleted_count INTEGER;
BEGIN
    DELETE FROM studio_locks

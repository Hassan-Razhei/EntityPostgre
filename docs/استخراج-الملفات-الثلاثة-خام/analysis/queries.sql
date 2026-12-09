-- أمثلة استعلامات SQLite
-- كل رسائل المستخدم:
SELECT step_index, created_at, substr(content,1,300)
FROM records WHERE source='USER_EXPLICIT' ORDER BY step_index;

-- كل ردود الموديل:
SELECT step_index, created_at, substr(content,1,300)
FROM records WHERE type='PLANNER_RESPONSE' ORDER BY step_index;

-- البحث النصي:
SELECT step_index, snippet(records_fts, 0, '[', ']', '…', 20)
FROM records_fts WHERE records_fts MATCH 'INodeContract';

-- كل الإجراءات على ملف معين:
SELECT step_index, created_at, type, substr(raw_line,1,500)
FROM records WHERE raw_line LIKE '%entity_database_content_blueprint_corrections.md%'
ORDER BY step_index;

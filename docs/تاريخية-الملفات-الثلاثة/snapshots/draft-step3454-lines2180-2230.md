        $pendingOps = DB::table("pending_tree_operations")
            ->where("status", "pending")
            ->orderBy("created_at", "asc")
            ->limit(10)
            ->get();

        foreach ($pendingOps as $op) {
            DB::table("pending_tree_operations")->where("id", $op->id)->update(["status" => "processing"]);

            try {
                do {
                    if ($op->operation === "soft_delete") {
                        // معالجة دفعات الحذف الناعم للأشجار الكبرى
                        $sql = "
                            WITH batch AS (
                                SELECT id FROM content_nodes
                                WHERE entity_type = ? 
                                  AND entity_id = ? 
                                  AND path <@ ?::ltree 
                                  AND deleted_at IS NULL
                                LIMIT 5000
                                FOR UPDATE SKIP LOCKED
                            )
                            UPDATE content_nodes
                            SET deleted_at = ?
                            WHERE id IN (SELECT id FROM batch)
                        ";
                        $affected = DB::update($sql, [
                            $op->entity_type, 
                            $op->entity_id, 
                            $op->root_path, 
                            $op->deleted_at
                        ]);
                    } elseif ($op->operation === "restore") {
                        // معالجة دفعات الاسترجاع للأشجار الكبرى مع المطابقة الصارمة للختم الزمني
                        $sql = "
                            WITH batch AS (
                                SELECT id FROM content_nodes
                                WHERE entity_type = ? 
                                  AND entity_id = ? 
                                  AND path <@ ?::ltree 
                                  AND deleted_at = ?
                                LIMIT 5000
                                FOR UPDATE SKIP LOCKED
                            )
                            UPDATE content_nodes
                            SET deleted_at = NULL
                            WHERE id IN (SELECT id FROM batch)
                        ";
                        $affected = DB::update($sql, [
                            $op->entity_type,

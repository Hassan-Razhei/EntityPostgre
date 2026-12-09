{
    public function splitBlock(
        string $entityType, 
        string $entityId, 
        string $originalBlockId, 
        array $firstHalfAst, 
        array $secondHalfAst
    ): void {
        $firstBlockId = (string) Str::uuid();
        $secondBlockId = (string) Str::uuid();

        // فحص الـ AST لاستخراج المعرفات الواقعة في كل نصف
        $linksInSecondHalf = $this->extractLinkIdsFromAst($secondHalfAst);
        $commentsInSecondHalf = $this->extractCommentIdsFromAst($secondHalfAst);

        DB::transaction(function () use (
            $entityType, $entityId, $originalBlockId, 
            $firstBlockId, $secondBlockId, 
            $linksInSecondHalf, $commentsInSecondHalf
        ) {
            // 1. تسجيل أنساب الكتل للجهتين
            BlockLineage::create([
                'entity_type'  => $entityType,
                'entity_id'    => $entityId,
                'old_block_id' => $originalBlockId,
                'new_block_id' => $firstBlockId,
                'action'       => 'split',
            ]);

            BlockLineage::create([
                'entity_type'  => $entityType,
                'entity_id'    => $entityId,
                'old_block_id' => $originalBlockId,
                'new_block_id' => $secondBlockId,
                'action'       => 'split',
            ]);

            // 2. ترحيل الروابط المعرفية للنصف الصحيح دلالياً
            if (!empty($linksInSecondHalf)) {
                KnowledgeLink::whereIn('id', $linksInSecondHalf)
                    ->update(['source_block_id' => $secondBlockId]);
            }

            // 3. ترحيل التعليقات الذرية للنصف الصحيح لحمايتها من اليُتم
            if (!empty($commentsInSecondHalf)) {
                Comment::where('entity_type', $entityType)
                    ->where('entity_id', $entityId)
                    ->where('anchor_id', $originalBlockId)
                    ->whereIn('id', $commentsInSecondHalf)
                    ->update(['anchor_id' => $secondBlockId]);
            }
        });
    }
}
```

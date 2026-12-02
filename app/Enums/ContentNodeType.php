<?php

namespace App\Enums;

/**
 * أنواع عُقد المحتوى القابلة للحفظ كأسطر في جدول content_nodes حصراً.
 *
 * المرجع: دستور قاعدة البيانات 1.4 (عتبة التفكيك)، 2.1–2.3، و3.6.
 * كل ما دون العتبة (section, qism, masalah, paragraph...) يعيش في content_json
 * ويُمثَّل بـ EditorNodeType لا بهذا التعداد.
 */
enum ContentNodeType: string
{
    case SUB_BOOK = 'sub-book';
    case VOLUME = 'volume';
    case PART = 'part';
    case BAB = 'bab';
    case CHAPTER = 'chapter';
    case FOLIO = 'folio';
    case PAGE = 'page';
    case SEGMENT = 'segment';
    case SCENE = 'scene';

    /**
     * Get allowed content row types for a given entity type.
     *
     * @return self[]
     */
    public static function allowedFor(EntityType $entityType): array
    {
        return match ($entityType) {
            EntityType::BOOK => [
                self::SUB_BOOK,
                self::VOLUME,
                self::PART,
                self::BAB,
                self::CHAPTER,
            ],
            EntityType::MANUSCRIPT => [
                self::FOLIO,
                self::PAGE,
            ],
            EntityType::AUDIO => [
                self::SEGMENT,
            ],
            EntityType::VIDEO => [
                self::SEGMENT,
                self::SCENE,
            ],
        };
    }

    /**
     * Get the visual mapping for all allowed content types for a given entity type.
     *
     * @return array<string, array{tag: string, behavior: string, label: string}>
     */
    public static function getVisualMap(EntityType $entityType): array
    {
        $allowed = self::allowedFor($entityType);
        $map = [];

        foreach ($allowed as $type) {
            $config = match ($type) {
                self::SUB_BOOK => ['tag' => 'h1', 'behavior' => 'container'],
                self::VOLUME, self::PART => ['tag' => 'h2', 'behavior' => 'container'],
                self::BAB => ['tag' => 'h3', 'behavior' => 'container'],
                self::CHAPTER => ['tag' => 'h4', 'behavior' => 'container'],
                self::FOLIO, self::PAGE, self::SEGMENT, self::SCENE => ['tag' => 'h4', 'behavior' => 'marker'],
            };

            $map[$type->value] = array_merge($config, ['label' => $type->label()]);
        }

        return $map;
    }

    /**
     * Get the default/primary content type for an entity.
     */
    public static function defaultFor(EntityType $entityType): self
    {
        return match ($entityType) {
            EntityType::BOOK => self::CHAPTER,
            EntityType::MANUSCRIPT => self::PAGE,
            EntityType::AUDIO => self::SEGMENT,
            EntityType::VIDEO => self::SCENE,
        };
    }

    /**
     * Check if this content type is valid for the given entity type.
     */
    public function isValidFor(EntityType $entityType): bool
    {
        return in_array($this, self::allowedFor($entityType), true);
    }

    /**
     * Get Arabic label for this content type.
     */
    public function label(): string
    {
        return match ($this) {
            self::SUB_BOOK => 'كتاب فرعي',
            self::VOLUME => 'مجلد',
            self::PART => 'جزء',
            self::BAB => 'باب',
            self::CHAPTER => 'فصل',
            self::FOLIO => 'ورقة',
            self::PAGE => 'صفحة',
            self::SEGMENT => 'مقطع',
            self::SCENE => 'مشهد',
        };
    }

    /**
     * Get allowed values as strings for a given entity type.
     *
     * @return string[]
     */
    public static function allowedValuesFor(EntityType $entityType): array
    {
        return array_map(
            fn (self $enum) => $enum->value,
            self::allowedFor($entityType)
        );
    }
}

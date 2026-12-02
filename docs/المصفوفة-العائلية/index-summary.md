# فهرس العناصر الموحّد (المشرف)

- الصفوف: **138** عضواً/مفتاحاً موحّداً.
- المصدر: `members-matrix.csv` للكشوف الأربعة + أعضاء `Entity` الحالية.
- التطبيع: `versions()/versions` → `versions`؛ `authors()/authors` → `authors`؛ docblocks → `docblock`؛ fillable keys كما هي.

| member | kind | models | raw example |
|---|---|---|---|
| `constants` | structural | Book, Manuscript | class constants |
| `extends Entity` | structural | Book, Entity, Manuscript | class Book extends Entity |
| `hooks` | structural | Book, Entity, Manuscript | booted()/saving()/deleting() |
| `namespace` | structural | Book, Entity | namespace App\Models; |
| `scopes` | structural | Book, Manuscript | local scopes |
| `traits` | structural | Manuscript | traits محلية |
| `$appends` | property | Book, Entity, Manuscript | $appends |
| `$casts` | property | Book, Manuscript | $casts |
| `$dates` | property | Entity |  |
| `$fillable` | property | Book, Entity | protected $fillable (property) |
| `$hidden` | property | Book, Manuscript | $hidden |
| `$table` | property | Entity, Manuscript, Video | $table |
| `HasCommonScopes` | trait | Entity |  |
| `HasFactory` | trait | Entity |  |
| `HasPolymorphicRelations` | trait | Entity |  |
| `HasUuids` | trait | Entity |  |
| `SoftDeletes` | trait | Entity |  |
| `activities` | relation | Entity |  |
| `authors` | relation | Audio, Book, Entity, Manuscript, Video | authors |
| `book` | relation | Manuscript | book |
| `bookers` | relation | Book, Entity | bookers() |
| `categories` | relation | Entity |  |
| `children` | relation | Audio, Entity, Manuscript, Video | children |
| `collections` | relation | Entity |  |
| `comments` | relation | Entity |  |
| `contents` | relation | Entity |  |
| `deletions` | relation | Entity |  |
| `language` | relation | Manuscript | language |
| `nodes` | relation | Book, Entity | nodes() |
| `notes` | relation | Entity, Manuscript | notes |
| `publisher` | relation | Manuscript | publisher |
| `segments` | relation | Audio | segments |
| `series` | relation | Entity |  |
| `tags` | relation | Entity |  |
| `topics` | relation | Book | topics() |
| `versions` | relation | Audio, Book, Entity, Manuscript, Video | versions |
| `getAgeAttribute` | function | Manuscript | getAgeAttribute() |
| `getBitrateFormattedAttribute` | function | Audio | getBitrateFormattedAttribute |
| `getCached` | function | Entity |  |
| `getCachedStats` | function | Entity |  |
| `getCachedWithRelations` | function | Entity |  |
| `getCenturyDisplayAttribute` | function | Manuscript | getCenturyDisplayAttribute() |
| `getCoverUrlAttribute` | function | Entity |  |
| `getDimensionsAttribute` | function | Manuscript | getDimensionsAttribute() |
| `getDisplayNameAttribute` | function | Book | getDisplayNameAttribute() |
| `getDurationAttribute` | function | Audio, Video | getDurationAttribute |
| `getDurationFormattedAttribute` | function | Audio | getDurationFormattedAttribute |
| `getDurationInMinutesAttribute` | function | Audio | getDurationInMinutesAttribute |
| `getFileUrlAttribute` | function | Entity |  |
| `getFormattedSerialNumberAttribute` | function | Entity |  |
| `getLocationAttribute` | function | Manuscript | getLocationAttribute() |
| `getManuscriptCenturyAttribute` | function | Manuscript | getManuscriptCenturyAttribute() |
| `getManuscriptCenturyLabelAttribute` | function | Manuscript | getManuscriptCenturyLabelAttribute() |
| `getManuscriptEndAttribute` | function | Manuscript | getManuscriptEndAttribute() |
| `getManuscriptStartAttribute` | function | Manuscript | getManuscriptStartAttribute() |
| `getPagesAttribute` | function | Manuscript | getPagesAttribute() |
| `getPagesFormattedAttribute` | function | Manuscript | getPagesFormattedAttribute() |
| `getRouteKeyName` | function | Entity |  |
| `getSampleRateFormattedAttribute` | function | Audio | getSampleRateFormattedAttribute |
| `getTypeAttribute` | function | Entity |  |
| `isAncient` | function | Manuscript | isAncient() |
| `isModern` | function | Manuscript | isModern() |
| `is_autograph` | function | Manuscript | is_autograph |
| `is_composite` | function | Manuscript | is_composite |
| `is_verified` | function | Manuscript | is_verified |
| `isbn` | function | Book | 'isbn' |
| `setDimensionsAttribute` | function | Manuscript | setDimensionsAttribute() |
| `setDurationAttribute` | function | Audio, Video | setDurationAttribute |
| `setLocationAttribute` | function | Manuscript | setLocationAttribute() |
| `setManuscriptCenturyAttribute` | function | Manuscript | setManuscriptCenturyAttribute() |
| `setManuscriptCenturyLabelAttribute` | function | Manuscript | setManuscriptCenturyLabelAttribute() |
| `setManuscriptEndAttribute` | function | Manuscript | setManuscriptEndAttribute() |
| `setManuscriptStartAttribute` | function | Manuscript | setManuscriptStartAttribute() |
| `setPagesAttribute` | function | Manuscript | setPagesAttribute() |
| `HybridRelations` | fillable_key | Audio, Video | HybridRelations |
| `audio_codec` | fillable_key | Video | audio_codec |
| `author` | fillable_key | Book, Manuscript | 'author' |
| `bitrate` | fillable_key | Audio | bitrate |
| `book_id` | fillable_key | Manuscript | book_id |
| `catalog_number` | fillable_key | Manuscript | catalog_number |
| `century` | fillable_key | Manuscript | century |
| `century_label` | fillable_key | Manuscript | century_label |
| `children() (BookChild` | fillable_key | Book | children() (BookChild) |
| `city` | fillable_key | Manuscript | city |
| `code` | fillable_key | Audio, Manuscript, Video | code |
| `codicological_records` | fillable_key | Manuscript | codicological_records |
| `collection_name` | fillable_key | Manuscript | collection_name |
| `colophon` | fillable_key | Manuscript | colophon |
| `completeness_status` | fillable_key | Manuscript | completeness_status |
| `composite_order` | fillable_key | Manuscript | composite_order |
| `composite_parent_id` | fillable_key | Manuscript | composite_parent_id |
| `copy_date` | fillable_key | Manuscript | copy_date |
| `copy_hijri_year` | fillable_key | Manuscript | copy_hijri_year |
| `country` | fillable_key | Manuscript | country |
| `cover_path` | fillable_key | Audio, Book, Manuscript, Video | 'cover_path' |
| `created_at` | fillable_key | Audio, Book, Manuscript, Video | 'created_at' |
| `description` | fillable_key | Audio, Book, Manuscript, Video | 'description' |
| `dimensions` | fillable_key | Manuscript | dimensions |
| `duration` | fillable_key | Audio, Video | duration |
| `duration_ms` | fillable_key | Audio, Video | duration_ms |
| `explicit` | fillable_key | Manuscript | explicit |
| `file_path` | fillable_key | Audio, Book, Manuscript, Video | 'file_path' |
| `file_size` | fillable_key | Audio | file_size |
| `folios_count` | fillable_key | Manuscript | folios_count |
| `format` | fillable_key | Audio, Video | format |
| `height_cm` | fillable_key | Manuscript | height_cm |
| `incipit` | fillable_key | Manuscript | incipit |
| `inscriptions` | fillable_key | Manuscript | inscriptions |
| `language_id` | fillable_key | Manuscript | language_id |
| `lines_per_page` | fillable_key | Manuscript | lines_per_page |
| `location` | fillable_key | Manuscript | location |
| `madhab` | fillable_key | Manuscript | madhab |
| `manuscript_century` | fillable_key | Manuscript | manuscript_century |
| `manuscript_century_label` | fillable_key | Manuscript | manuscript_century_label |
| `manuscript_end` | fillable_key | Manuscript | manuscript_end |
| `manuscript_start` | fillable_key | Manuscript | manuscript_start |
| `material_type` | fillable_key | Manuscript | material_type |
| `metadata` | fillable_key | Manuscript | metadata |
| `original_title` | fillable_key | Manuscript | original_title |
| `pages` | fillable_key | Manuscript | pages |
| `pages_count` | fillable_key | Manuscript | pages_count |
| `parts` | fillable_key | Manuscript | parts |
| `quires_count` | fillable_key | Manuscript | quires_count |
| `repository` | fillable_key | Manuscript | repository |
| `sample_rate` | fillable_key | Audio | sample_rate |
| `scribe` | fillable_key | Manuscript | scribe |
| `script_type` | fillable_key | Manuscript | script_type |
| `shelf_mark` | fillable_key | Manuscript | shelf_mark |
| `slug` | fillable_key | Audio, Book, Manuscript, Video | 'slug' |
| `status` | fillable_key | Audio, Book, Manuscript, Video | 'status' |
| `table = 'books` | fillable_key | Book | protected $table = 'books' |
| `title` | fillable_key | Audio, Book, Manuscript, Video | 'title' |
| `updated_at` | fillable_key | Audio, Book, Manuscript, Video | 'updated_at' |
| `use HasFactory (+ import` | fillable_key | Book | use HasFactory (+ import) |
| `use HybridRelations (+ import` | fillable_key | Book | use HybridRelations (+ import) |
| `video_codec` | fillable_key | Video | video_codec |
| `width_cm` | fillable_key | Manuscript | width_cm |
| `docblock` | doc | Audio, Book, Entity, Video | docblock |

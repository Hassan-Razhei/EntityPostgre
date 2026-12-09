CREATE INDEX idx_authorables_entity ON authorables(authorable_type, authorable_id);

-- 4. جسر ربط الأصول بالمحققين والنساخ والمترجمين مع الدور المنضبط (Bookables Pivot with Roles)
CREATE TABLE bookables (
    booker_id UUID NOT NULL REFERENCES bookers(id) ON DELETE CASCADE,
    bookable_type VARCHAR(50) NOT NULL,
    bookable_id UUID NOT NULL,
    role VARCHAR(50) NOT NULL CHECK (role IN ('investigator', 'scribe', 'translator', 'reviser', 'reader', 'commentator', 'preface_writer')),
    order_index INTEGER DEFAULT 0,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    PRIMARY KEY (booker_id, bookable_type, bookable_id, role)
);

CREATE INDEX idx_bookables_entity ON bookables(bookable_type, bookable_id, role);
```

    images_count INTEGER DEFAULT 0,
    codicological_records JSONB DEFAULT '{}'::jsonb,
    metadata JSONB DEFAULT '{}'::jsonb,
    language_id UUID REFERENCES languages(id) ON DELETE SET NULL,
    description TEXT,
    notes TEXT,
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    collated_by UUID REFERENCES users(id) ON DELETE SET NULL,
    is_verified BOOLEAN DEFAULT FALSE,
    views_count INTEGER DEFAULT 0,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_manuscripts_repo_shelf ON manuscripts(repository, shelf_mark);
CREATE INDEX idx_manuscripts_century_script ON manuscripts(century, script_type);
CREATE INDEX idx_manuscripts_year_status ON manuscripts(copy_hijri_year, status);
CREATE INDEX idx_manuscripts_book_status ON manuscripts(book_id, status);
CREATE INDEX idx_manuscripts_codicological_gin ON manuscripts USING GIN (codicological_records);
CREATE INDEX idx_manuscripts_metadata_gin ON manuscripts USING GIN (metadata);

-- 3. جدول الصوتيات (الأصل الصوتي - Audio Asset)
CREATE TABLE audios (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    serial_number BIGSERIAL UNIQUE NOT NULL,
    title VARCHAR(500) NOT NULL,
    subtitle VARCHAR(500),
    slug VARCHAR(255) UNIQUE NOT NULL,
    code VARCHAR(50),
    status VARCHAR(30) DEFAULT 'draft' CHECK (status IN ('draft', 'uploaded', 'transcribed', 'verified', 'published')),
    content_type VARCHAR(50) DEFAULT 'lecture',
    speaker VARCHAR(255),
    series_id UUID REFERENCES series(id) ON DELETE SET NULL,
    episode_number INTEGER,
    event_name VARCHAR(255),
    recording_date DATE,
    recording_hijri_year INTEGER,
    recording_location VARCHAR(255),
    recording_city VARCHAR(100),
    recording_country VARCHAR(100),
    duration_ms BIGINT DEFAULT 0,
    file_path VARCHAR(1000),
    cover_path VARCHAR(1000),
    file_size_bytes BIGINT DEFAULT 0,
    format VARCHAR(20) DEFAULT 'mp3',
    bitrate INTEGER,
    sample_rate INTEGER,
    channels VARCHAR(20) DEFAULT 'mono',
    file_checksum VARCHAR(64),
    waveform_data JSONB,
    transcription_status VARCHAR(30) DEFAULT 'not_started' CHECK (transcription_status IN ('not_started', 'in_progress', 'reviewed', 'final')),
    transcriber_id UUID REFERENCES users(id) ON DELETE SET NULL,
    transcription_completed_at TIMESTAMP WITH TIME ZONE,
    segments_count INTEGER DEFAULT 0,
    book_id UUID REFERENCES books(id) ON DELETE SET NULL,
    language_id UUID REFERENCES languages(id) ON DELETE SET NULL,
    abstract TEXT,
    description TEXT,
    metadata JSONB DEFAULT '{}'::jsonb,
    license_type VARCHAR(50) DEFAULT 'public_domain',
    copyright_status VARCHAR(50) DEFAULT 'unknown',
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    is_featured BOOLEAN DEFAULT FALSE,
    views_count INTEGER DEFAULT 0,
    plays_count INTEGER DEFAULT 0,
    downloads_count INTEGER DEFAULT 0,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_audios_series_episode ON audios(series_id, episode_number);
CREATE INDEX idx_audios_content_status ON audios(content_type, status);
CREATE INDEX idx_audios_book_status ON audios(book_id, status);
CREATE INDEX idx_audios_year_status ON audios(recording_hijri_year, status);
CREATE INDEX idx_audios_metadata_gin ON audios USING GIN (metadata);

-- 4. جدول المرئيات (الأصل المرئي - Video Asset)
CREATE TABLE videos (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    serial_number BIGSERIAL UNIQUE NOT NULL,
    title VARCHAR(500) NOT NULL,
    subtitle VARCHAR(500),
    slug VARCHAR(255) UNIQUE NOT NULL,
    code VARCHAR(50),
    status VARCHAR(30) DEFAULT 'draft' CHECK (status IN ('draft', 'uploaded', 'transcribed', 'verified', 'published')),
    content_type VARCHAR(50) DEFAULT 'lecture',
    speaker VARCHAR(255),
    series_id UUID REFERENCES series(id) ON DELETE SET NULL,
    season_number INTEGER,
    episode_number INTEGER,
    event_name VARCHAR(255),
    recording_date DATE,
    recording_hijri_year INTEGER,
    recording_location VARCHAR(255),
    recording_city VARCHAR(100),
    recording_country VARCHAR(100),
    duration_ms BIGINT DEFAULT 0,
    resolution VARCHAR(20),
    width_pixels INTEGER,
    height_pixels INTEGER,
    frame_rate NUMERIC(5, 2),
    format VARCHAR(20) DEFAULT 'mp4',
    file_size_bytes BIGINT DEFAULT 0,
    file_checksum VARCHAR(64),
    stream_url VARCHAR(1000),
    external_id VARCHAR(255),
    file_path VARCHAR(1000),
    cover_path VARCHAR(1000),
    thumbnail_path VARCHAR(1000),
    scenes_count INTEGER DEFAULT 0,
    slides_count INTEGER DEFAULT 0,
    segments_count INTEGER DEFAULT 0,
    transcription_status VARCHAR(30) DEFAULT 'not_started' CHECK (transcription_status IN ('not_started', 'in_progress', 'reviewed', 'final')),
    transcriber_id UUID REFERENCES users(id) ON DELETE SET NULL,
    transcription_completed_at TIMESTAMP WITH TIME ZONE,
    audio_id UUID REFERENCES audios(id) ON DELETE SET NULL,
    book_id UUID REFERENCES books(id) ON DELETE SET NULL,
    language_id UUID REFERENCES languages(id) ON DELETE SET NULL,
    abstract TEXT,
    description TEXT,
    metadata JSONB DEFAULT '{}'::jsonb,
    license_type VARCHAR(50) DEFAULT 'public_domain',
    copyright_status VARCHAR(50) DEFAULT 'unknown',
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    is_featured BOOLEAN DEFAULT FALSE,
    views_count INTEGER DEFAULT 0,
    plays_count INTEGER DEFAULT 0,
    downloads_count INTEGER DEFAULT 0,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_videos_series_season_ep ON videos(series_id, season_number, episode_number);

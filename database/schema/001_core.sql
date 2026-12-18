-- PostgreSQL 17; run as dedicated migration owner in private schema takaful.
CREATE EXTENSION IF NOT EXISTS btree_gist WITH SCHEMA public;

CREATE TABLE organizations (
 id bigserial PRIMARY KEY, name varchar(180) NOT NULL UNIQUE, kind varchar(30) NOT NULL CHECK(kind IN ('government','ngo','association','international')),
 license_no varchar(100), contact varchar(150), active boolean NOT NULL DEFAULT true,
 created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE TABLE users (
 id bigserial PRIMARY KEY, name varchar(120) NOT NULL, email varchar(255) NOT NULL UNIQUE CHECK(email=lower(email)), password varchar(255) NOT NULL,
 role varchar(24) NOT NULL CHECK(role IN ('admin','coordinator','registrar','reviewer','partner')),
 organization_id bigint REFERENCES organizations(id) ON DELETE RESTRICT,
 active boolean NOT NULL DEFAULT true, remember_token varchar(100), created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now(),
 CHECK ((role='partner') = (organization_id IS NOT NULL))
);
CREATE TABLE sessions (
 id varchar(255) PRIMARY KEY, user_id bigint REFERENCES users(id) ON DELETE CASCADE, ip_address varchar(45), user_agent text,
 payload text NOT NULL, last_activity integer NOT NULL
);
CREATE INDEX sessions_last_activity ON sessions(last_activity);
CREATE INDEX sessions_user_id ON sessions(user_id);
CREATE TABLE sectors (
 id bigserial PRIMARY KEY, code varchar(30) NOT NULL UNIQUE, name varchar(100) NOT NULL UNIQUE
);
CREATE TABLE organization_sectors (
 organization_id bigint NOT NULL REFERENCES organizations(id), sector_id bigint NOT NULL REFERENCES sectors(id),
 PRIMARY KEY(organization_id,sector_id)
);
CREATE TABLE households (
 id bigserial PRIMARY KEY, code varchar(30) NOT NULL UNIQUE,
 head_name varchar(180) NOT NULL, phone_ciphertext text, origin_governorate varchar(100) NOT NULL, origin_district varchar(100) NOT NULL,
 current_governorate varchar(100) NOT NULL, current_district varchar(100) NOT NULL, current_locality varchar(180),
 shelter varchar(30) NOT NULL CHECK(shelter IN ('camp','rent','host','own','temporary','other')),
 displacement_status varchar(24) NOT NULL CHECK(displacement_status IN ('displaced','returned','relocated','host','other')),
 income_band varchar(20) NOT NULL CHECK(income_band IN ('none','low','medium','unknown')),
 verification_status varchar(20) NOT NULL DEFAULT 'pending' CHECK(verification_status IN ('pending','verified','review','archived')),
 created_by bigint NOT NULL REFERENCES users(id), verified_by bigint REFERENCES users(id), verified_at timestamptz,
 created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now(),
 CHECK (verification_status <> 'verified' OR (verified_by IS NOT NULL AND verified_at IS NOT NULL))
);
CREATE INDEX households_region ON households(current_governorate,current_district,verification_status);
CREATE INDEX households_head_name ON households(head_name);
CREATE TABLE persons (
 id bigserial PRIMARY KEY, household_id bigint NOT NULL REFERENCES households(id) ON DELETE RESTRICT, code varchar(30) NOT NULL UNIQUE,
 full_name varchar(180) NOT NULL, sex varchar(12) NOT NULL CHECK(sex IN ('male','female','unknown')),
 birth_date date, relation varchar(30) NOT NULL CHECK(relation IN ('head','spouse','child','parent','relative','other')),
 identity_hash char(64) UNIQUE, identity_last4 varchar(4),
 education_status varchar(25) NOT NULL DEFAULT 'unknown' CHECK(education_status IN ('enrolled','out_of_school','graduated','not_applicable','unknown')),
 orphan boolean NOT NULL DEFAULT false, disability boolean NOT NULL DEFAULT false, chronic_condition boolean NOT NULL DEFAULT false,
 disability_detail_ciphertext text, chronic_detail_ciphertext text, created_at timestamptz NOT NULL DEFAULT now(),
 UNIQUE(id,household_id)
);
CREATE UNIQUE INDEX persons_one_head ON persons(household_id) WHERE relation='head';
CREATE INDEX persons_household ON persons(household_id);
CREATE TABLE displacement_movements (
 id bigserial PRIMARY KEY, household_id bigint NOT NULL REFERENCES households(id),
 from_governorate varchar(100) NOT NULL, from_district varchar(100) NOT NULL, from_locality varchar(180),
 to_governorate varchar(100) NOT NULL, to_district varchar(100) NOT NULL, to_locality varchar(180),
 departure_on date NOT NULL, arrival_on date, reason varchar(180), movement_kind varchar(20) NOT NULL CHECK(movement_kind IN ('displacement','return','relocation')),
 recorded_by bigint NOT NULL REFERENCES users(id), created_at timestamptz NOT NULL DEFAULT now(),
 CHECK (arrival_on IS NULL OR arrival_on >= departure_on)
);
CREATE INDEX movements_household_date ON displacement_movements(household_id,departure_on DESC);
CREATE TABLE needs (
 id bigserial PRIMARY KEY, household_id bigint NOT NULL REFERENCES households(id), person_id bigint,
 sector_id bigint NOT NULL REFERENCES sectors(id), priority smallint NOT NULL CHECK(priority BETWEEN 1 AND 4),
 status varchar(20) NOT NULL DEFAULT 'open' CHECK(status IN ('open','met','review')),
 assessed_on date NOT NULL, assessed_by bigint NOT NULL REFERENCES users(id),
 notes_ciphertext text, created_at timestamptz NOT NULL DEFAULT now(),
 FOREIGN KEY(person_id,household_id) REFERENCES persons(id,household_id)
);
CREATE UNIQUE INDEX needs_open_unique ON needs(household_id,coalesce(person_id,0),sector_id) WHERE status='open';
CREATE INDEX needs_sector_priority ON needs(sector_id,status,priority DESC);
CREATE TABLE intervention_types (
 id bigserial PRIMARY KEY, sector_id bigint NOT NULL REFERENCES sectors(id),
 code varchar(30) NOT NULL UNIQUE, name varchar(120) NOT NULL, scope varchar(12) NOT NULL CHECK(scope IN ('household','person')),
 cooldown_months smallint NOT NULL DEFAULT 0 CHECK(cooldown_months BETWEEN 0 AND 24),
 cooldown_days smallint NOT NULL DEFAULT 0 CHECK(cooldown_days BETWEEN 0 AND 365),
 reservation_days smallint NOT NULL DEFAULT 7 CHECK(reservation_days BETWEEN 1 AND 90),
 active boolean NOT NULL DEFAULT false, approved_by bigint REFERENCES users(id), approved_at timestamptz,
 CHECK(cooldown_months > 0 OR cooldown_days > 0),
 CHECK(NOT active OR (approved_by IS NOT NULL AND approved_at IS NOT NULL)),
 UNIQUE(id,sector_id), UNIQUE(id,scope)
);
CREATE TABLE projects (
 id bigserial PRIMARY KEY, organization_id bigint NOT NULL, sector_id bigint NOT NULL,
 intervention_type_id bigint NOT NULL, name varchar(180) NOT NULL, starts_on date NOT NULL, ends_on date NOT NULL,
 capacity integer NOT NULL CHECK(capacity>0), status varchar(16) NOT NULL DEFAULT 'active' CHECK(status IN ('active','closed','paused')),
 created_by bigint NOT NULL REFERENCES users(id), created_at timestamptz NOT NULL DEFAULT now(),
 FOREIGN KEY (organization_id,sector_id) REFERENCES organization_sectors(organization_id,sector_id),
 FOREIGN KEY (intervention_type_id,sector_id) REFERENCES intervention_types(id,sector_id),
 CHECK(ends_on>=starts_on), UNIQUE(id,intervention_type_id)
);
CREATE TABLE assistance_events (
 id bigserial PRIMARY KEY, project_id bigint NOT NULL, intervention_type_id bigint NOT NULL,
 household_id bigint NOT NULL REFERENCES households(id), person_id bigint, scope varchar(12) NOT NULL,
 recipient_key text GENERATED ALWAYS AS (CASE WHEN scope='household' THEN 'H:'||household_id::text ELSE 'P:'||person_id::text END) STORED,
 status varchar(15) NOT NULL DEFAULT 'reserved' CHECK(status IN ('reserved','delivered','cancelled','expired')),
 effective_from date NOT NULL, eligible_on date NOT NULL,
 delivered_on date, ref_no varchar(80) UNIQUE, recorded_by bigint NOT NULL REFERENCES users(id), finalized_by bigint REFERENCES users(id),
 policy_months smallint NOT NULL CHECK(policy_months BETWEEN 0 AND 24), policy_days smallint NOT NULL CHECK(policy_days BETWEEN 0 AND 365),
 cancellation_reason varchar(200), created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now(),
 FOREIGN KEY (project_id,intervention_type_id) REFERENCES projects(id,intervention_type_id),
 FOREIGN KEY (intervention_type_id,scope) REFERENCES intervention_types(id,scope),
 FOREIGN KEY (person_id,household_id) REFERENCES persons(id,household_id),
 CHECK((scope='household' AND person_id IS NULL) OR (scope='person' AND person_id IS NOT NULL)),
 CHECK(effective_from < eligible_on),
 CHECK(policy_months>0 OR policy_days>0),
 CHECK(status<>'delivered' OR (delivered_on=effective_from AND ref_no IS NOT NULL AND finalized_by IS NOT NULL)),
 CONSTRAINT assistance_no_overlap EXCLUDE USING gist (
   recipient_key WITH =, intervention_type_id WITH =, daterange(effective_from,eligible_on,'[)') WITH &&
 ) WHERE (status IN ('reserved','delivered'))
);
CREATE INDEX assistance_household ON assistance_events(household_id,created_at DESC);
CREATE INDEX assistance_project_status ON assistance_events(project_id,status,eligible_on);
CREATE INDEX assistance_person ON assistance_events(person_id);
CREATE TABLE audit_logs (
 id bigserial PRIMARY KEY, actor_id bigint NOT NULL REFERENCES users(id),
 action varchar(60) NOT NULL, entity_type varchar(40) NOT NULL, entity_id bigint NOT NULL,
 meta jsonb NOT NULL DEFAULT '{}'::jsonb, created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX audit_entity ON audit_logs(entity_type,entity_id,created_at DESC);
CREATE TABLE review_requests (
 id bigserial PRIMARY KEY, household_id bigint NOT NULL REFERENCES households(id), assistance_event_id bigint REFERENCES assistance_events(id),
 filed_by bigint NOT NULL REFERENCES users(id), reason_ciphertext text NOT NULL, status varchar(16) NOT NULL DEFAULT 'open' CHECK(status IN ('open','resolved')),
 resolution_ciphertext text, resolved_by bigint REFERENCES users(id), created_at timestamptz NOT NULL DEFAULT now(), resolved_at timestamptz
);
-- Application roles cannot use an anonymous/public REST endpoint to access this private schema.
REVOKE ALL ON SCHEMA takaful FROM PUBLIC;
INSERT INTO sectors(code,name) VALUES
 ('health','الصحة'),('food','الأمن الغذائي'),('nutrition','التغذية'),('shelter','المأوى'),('wash','المياه والإصحاح'),
 ('education','التعليم'),('protection','الحماية'),('cash','المساعدات النقدية'),('livelihood','سبل العيش'),
 ('disability','الإعاقة والتأهيل'),('orphan','كفالة الأيتام'),('nfi','المواد غير الغذائية');
INSERT INTO intervention_types(sector_id,code,name,scope,cooldown_months,cooldown_days)
SELECT id,'food_basket','سلة غذائية','household',3,0 FROM sectors WHERE code='food'
UNION ALL SELECT id,'health_visit','زيارة صحية','person',0,1 FROM sectors WHERE code='health'
UNION ALL SELECT id,'cash_transfer','مساعدة نقدية','household',1,0 FROM sectors WHERE code='cash'
UNION ALL SELECT id,'school_kit','مستلزمات تعليمية','person',6,0 FROM sectors WHERE code='education'
UNION ALL SELECT id,'shelter_kit','مساعدة إيواء','household',3,0 FROM sectors WHERE code='shelter';

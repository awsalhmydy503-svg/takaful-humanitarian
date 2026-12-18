-- Additive migration: never modify existing registry IDs or assistance history.
CREATE EXTENSION IF NOT EXISTS pg_trgm WITH SCHEMA public;

CREATE FUNCTION takaful.normalize_person_name(input text)
RETURNS text LANGUAGE sql IMMUTABLE STRICT PARALLEL SAFE
SET search_path = pg_catalog AS $$
 SELECT lower(trim(regexp_replace(
   translate(regexp_replace(input, '[ًٌٍَُِّْٰٕٓٔـ]', '', 'g'), 'أإآٱىة', 'اااايه'),
   '[[:space:]]+', ' ', 'g')));
$$;

ALTER TABLE takaful.persons ADD COLUMN normalized_name text
 GENERATED ALWAYS AS (takaful.normalize_person_name(full_name)) STORED;
CREATE INDEX persons_normalized_name_trgm ON takaful.persons USING gin (normalized_name gin_trgm_ops);

CREATE TABLE takaful.field_sites (
 id bigserial PRIMARY KEY, code varchar(30) NOT NULL UNIQUE,
 name varchar(180) NOT NULL, governorate varchar(100) NOT NULL, district varchar(100) NOT NULL,
 locality varchar(180), site_type varchar(20) NOT NULL CHECK(site_type IN ('formal','informal','collective','dispersed')),
 estimated_households integer CHECK(estimated_households>=0),
 estimated_persons integer CHECK(estimated_persons>=0),
 counted_on date NOT NULL, created_by bigint NOT NULL REFERENCES takaful.users(id),
 created_at timestamptz NOT NULL DEFAULT now(), UNIQUE(governorate,district,name)
);
CREATE INDEX field_sites_region ON takaful.field_sites(governorate,district);

CREATE TABLE takaful.field_assessments (
 id bigserial PRIMARY KEY, site_id bigint REFERENCES takaful.field_sites(id) ON DELETE RESTRICT,
 governorate varchar(100) NOT NULL, district varchar(100) NOT NULL, locality varchar(180),
 sector_id bigint NOT NULL REFERENCES takaful.sectors(id), assessed_on date NOT NULL,
 estimated_households integer CHECK(estimated_households>=0),
 estimated_persons integer CHECK(estimated_persons>=0),
 estimated_households_with_need integer CHECK(estimated_households_with_need>=0),
 priority smallint NOT NULL CHECK(priority BETWEEN 1 AND 4),
 source_kind varchar(20) NOT NULL CHECK(source_kind IN ('observation','key_informant','survey','other')),
 notes_ciphertext text, recorded_by bigint NOT NULL REFERENCES takaful.users(id),
 created_at timestamptz NOT NULL DEFAULT now(),
 CHECK(estimated_households_with_need IS NULL OR estimated_households IS NULL OR estimated_households_with_need<=estimated_households)
);
CREATE INDEX field_assessments_region_sector ON takaful.field_assessments(governorate,district,sector_id,assessed_on DESC);
CREATE INDEX field_assessments_site ON takaful.field_assessments(site_id,assessed_on DESC);

CREATE TABLE takaful.household_fsl_assessments (
 id bigserial PRIMARY KEY, household_id bigint NOT NULL REFERENCES takaful.households(id) ON DELETE RESTRICT,
 assessed_on date NOT NULL, income_disrupted boolean,
 days_without_food_30d smallint CHECK(days_without_food_30d BETWEEN 0 AND 30),
 difficulty_accessing_market boolean, food_available_days smallint CHECK(food_available_days BETWEEN 0 AND 365),
 prior_food_aid_6m boolean, prior_aid_org_ciphertext text,
 notes_ciphertext text, recorded_by bigint NOT NULL REFERENCES takaful.users(id),
 created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX fsl_household_date ON takaful.household_fsl_assessments(household_id,assessed_on DESC,id DESC);

CREATE TABLE takaful.coverage_plans (
 id bigserial PRIMARY KEY, project_id bigint NOT NULL REFERENCES takaful.projects(id) ON DELETE RESTRICT,
 governorate varchar(100) NOT NULL, district varchar(100) NOT NULL, locality varchar(180),
 site_id bigint REFERENCES takaful.field_sites(id) ON DELETE RESTRICT,
 target_group varchar(20) NOT NULL CHECK(target_group IN ('displaced','returned','host','mixed','other')),
 modality varchar(20) NOT NULL CHECK(modality IN ('cash','voucher','in_kind','service')),
 target_households integer NOT NULL CHECK(target_households>=0), starts_on date NOT NULL, ends_on date NOT NULL,
 created_by bigint NOT NULL REFERENCES takaful.users(id),
 created_at timestamptz NOT NULL DEFAULT now(), CHECK(ends_on>=starts_on)
);
CREATE INDEX coverage_plans_geodate ON takaful.coverage_plans(governorate,district,starts_on,ends_on);
CREATE UNIQUE INDEX coverage_plans_duplicate ON takaful.coverage_plans(project_id,governorate,district,coalesce(locality,''),coalesce(site_id,0),target_group,modality,starts_on,ends_on);

ALTER TABLE takaful.field_sites ENABLE ROW LEVEL SECURITY;
ALTER TABLE takaful.field_assessments ENABLE ROW LEVEL SECURITY;
ALTER TABLE takaful.household_fsl_assessments ENABLE ROW LEVEL SECURITY;
ALTER TABLE takaful.coverage_plans ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON SCHEMA takaful FROM PUBLIC;
REVOKE ALL ON FUNCTION takaful.normalize_person_name(text) FROM PUBLIC;
-- Only grant application access if the restricted role has already been provisioned.
DO $$ BEGIN
 IF EXISTS(SELECT 1 FROM pg_roles WHERE rolname='takaful_app') THEN
  GRANT EXECUTE ON FUNCTION takaful.normalize_person_name(text) TO takaful_app;
  GRANT SELECT, INSERT ON takaful.field_sites,takaful.field_assessments,takaful.household_fsl_assessments,takaful.coverage_plans TO takaful_app;
  GRANT USAGE, SELECT ON SEQUENCE takaful.field_sites_id_seq,takaful.field_assessments_id_seq,takaful.household_fsl_assessments_id_seq,takaful.coverage_plans_id_seq TO takaful_app;
 END IF;
END $$;

-- Policies target only the dedicated Laravel server role, never public clients.
DO $$ DECLARE t text; BEGIN
 IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname='takaful_app') THEN
  FOREACH t IN ARRAY ARRAY['field_sites','field_assessments','household_fsl_assessments','coverage_plans'] LOOP
   EXECUTE format('CREATE POLICY runtime_read ON takaful.%I FOR SELECT TO takaful_app USING (true)',t);
   EXECUTE format('CREATE POLICY runtime_insert ON takaful.%I FOR INSERT TO takaful_app WITH CHECK (true)',t);
  END LOOP;
 END IF;
END $$;

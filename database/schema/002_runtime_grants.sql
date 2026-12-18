-- OPTIONAL deployment procedure: run only using the schema owner after creating
-- a login role named takaful_app via the provider's secure role tooling.
-- Do not put the role's password in this file. This is not a Laravel migration.
BEGIN;
GRANT USAGE ON SCHEMA takaful TO takaful_app;
GRANT SELECT ON ALL TABLES IN SCHEMA takaful TO takaful_app;
GRANT INSERT, UPDATE ON
    takaful.organizations, takaful.users, takaful.organization_sectors,
    takaful.households, takaful.persons, takaful.displacement_movements,
    takaful.needs, takaful.intervention_types, takaful.projects,
    takaful.assistance_events, takaful.review_requests
TO takaful_app;
GRANT INSERT ON takaful.audit_logs TO takaful_app;
GRANT INSERT, UPDATE, DELETE ON takaful.sessions TO takaful_app;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA takaful TO takaful_app;
-- Explicitly remove destructive privileges, especially from audit history.
REVOKE UPDATE, DELETE, TRUNCATE ON takaful.audit_logs FROM takaful_app;
REVOKE DELETE, TRUNCATE ON takaful.households, takaful.persons,
    takaful.assistance_events, takaful.displacement_movements, takaful.needs,
    takaful.review_requests FROM takaful_app;
DO $$ DECLARE t text; BEGIN
 IF to_regclass('takaful.field_sites') IS NOT NULL THEN
    GRANT EXECUTE ON FUNCTION takaful.normalize_person_name(text) TO takaful_app;
    GRANT INSERT ON takaful.field_sites,takaful.field_assessments,takaful.household_fsl_assessments,takaful.coverage_plans TO takaful_app;
    FOREACH t IN ARRAY ARRAY['field_sites','field_assessments','household_fsl_assessments','coverage_plans'] LOOP
      IF NOT EXISTS (SELECT 1 FROM pg_policies WHERE schemaname='takaful' AND tablename=t AND policyname='runtime_read') THEN
        EXECUTE format('CREATE POLICY runtime_read ON takaful.%I FOR SELECT TO takaful_app USING (true)',t);
      END IF;
      IF NOT EXISTS (SELECT 1 FROM pg_policies WHERE schemaname='takaful' AND tablename=t AND policyname='runtime_insert') THEN
        EXECUTE format('CREATE POLICY runtime_insert ON takaful.%I FOR INSERT TO takaful_app WITH CHECK (true)',t);
      END IF;
    END LOOP;
 END IF;
END $$;
COMMIT;

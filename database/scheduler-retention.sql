-- Apply once as the database owner after the private complaints migration.
BEGIN;
CREATE FUNCTION lakbay_scheduler.expire_complaints() RETURNS void
LANGUAGE sql SECURITY DEFINER SET search_path = pg_catalog, pg_temp AS $body$
    DELETE FROM public.private_complaints
    WHERE created_at <= (now() AT TIME ZONE 'UTC') - interval '90 days';
$body$;

CREATE FUNCTION lakbay_scheduler.prune_audit() RETURNS void
LANGUAGE sql SECURITY DEFINER SET search_path = pg_catalog, pg_temp AS $body$
    WITH latest AS (
        SELECT max(id) AS id FROM public.audit_logs
        WHERE action IN ('photography.approve', 'photography.reject')
        GROUP BY entity_type
    ), removed AS (
        DELETE FROM public.audit_logs
        WHERE created_at <= (now() AT TIME ZONE 'UTC') - interval '12 months'
          AND id NOT IN (SELECT id FROM latest)
    )
    UPDATE public.audit_logs
    SET actor_id = NULL, actor_role = NULL, changes = NULL, ip_address = NULL, user_agent = NULL
    WHERE created_at <= (now() AT TIME ZONE 'UTC') - interval '12 months'
      AND id IN (SELECT id FROM latest)
      AND coalesce(actor_id::text, actor_role, changes::text, ip_address::text, user_agent) IS NOT NULL;
$body$;

REVOKE ALL ON FUNCTION lakbay_scheduler.expire_complaints(), lakbay_scheduler.prune_audit() FROM PUBLIC;
GRANT EXECUTE ON FUNCTION lakbay_scheduler.expire_complaints(), lakbay_scheduler.prune_audit() TO lakbay_maintenance;
COMMIT;

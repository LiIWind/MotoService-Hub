-- Historia statusów (wyzwalacz) i wyliczane podsumowania (widoki).

-- Historia powstaje w bazie, więc zapisze się także po zmianie statusu zrobionej poza aplikacją, np. w pgAdminie
CREATE FUNCTION record_order_status() RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        INSERT INTO order_status_history (order_id, status, changed_at)
        VALUES (NEW.id, NEW.status, NEW.created_at);
    ELSIF NEW.status <> OLD.status THEN
        INSERT INTO order_status_history (order_id, status, changed_at)
        VALUES (NEW.id, NEW.status, CURRENT_TIMESTAMP);
    END IF;

    RETURN NULL;
END;
$$;

CREATE TRIGGER orders_status_history
AFTER INSERT OR UPDATE OF status ON orders
FOR EACH ROW EXECUTE FUNCTION record_order_status();

-- Sumy i stan kosztorysu wynikają z pozycji, dlatego nie są zapisane w tabeli.
-- Kolejność warunków ma znaczenie: kosztorys z odrzuconą i czekającą pozycją nadal czeka na klienta.
CREATE VIEW v_estimate_totals AS
SELECT
    estimates.order_id,
    COALESCE(SUM(items.amount) FILTER (WHERE items.decision = 'agreed'), 0)::INTEGER AS total,
    COALESCE(SUM(items.amount) FILTER (WHERE items.decision = 'pending'), 0)::INTEGER AS pending,
    COALESCE(SUM(items.amount) FILTER (WHERE items.decision = 'declined'), 0)::INTEGER AS declined,
    CASE
        WHEN estimates.sent_at IS NULL THEN 'draft'
        WHEN COUNT(*) FILTER (WHERE items.decision = 'pending') > 0 THEN 'waiting'
        WHEN COUNT(*) FILTER (WHERE items.decision = 'declined') > 0 THEN 'declined'
        ELSE 'accepted'
    END AS state
FROM estimates
LEFT JOIN estimate_items AS items ON items.order_id = estimates.order_id
GROUP BY estimates.order_id;

-- Miesiąc liczymy w czasie warszawskim, bo w UTC wizyta z 1. dnia o północy trafiłaby do poprzedniego miesiąca
CREATE VIEW v_monthly_revenue AS
SELECT
    DATE_TRUNC('month', orders.starts_at AT TIME ZONE 'Europe/Warsaw')::DATE AS month,
    COUNT(*) FILTER (WHERE orders.status = 'picked_up')::INTEGER AS completed_orders,
    COALESCE(SUM(totals.total) FILTER (WHERE orders.status = 'picked_up'), 0)::INTEGER AS revenue,
    COALESCE(ROUND(AVG(COALESCE(totals.total, 0)) FILTER (WHERE orders.status = 'picked_up')), 0)::INTEGER AS average_order,
    COUNT(*) FILTER (WHERE orders.status = 'cancelled')::INTEGER AS cancelled_orders
FROM orders
LEFT JOIN v_estimate_totals AS totals ON totals.order_id = orders.id
GROUP BY 1;

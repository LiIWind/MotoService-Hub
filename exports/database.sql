--
-- PostgreSQL database dump
--

\restrict kC5Why9XaYc4gIeO8Z4giq0hOGdw8lSYqPGnZ1ubuFnQoXRWPhflWCR1DuF5q5m

-- Dumped from database version 16.15
-- Dumped by pg_dump version 16.15

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- Name: btree_gist; Type: EXTENSION; Schema: -; Owner: -
--

CREATE EXTENSION IF NOT EXISTS btree_gist WITH SCHEMA public;


--
-- Name: EXTENSION btree_gist; Type: COMMENT; Schema: -; Owner: -
--

COMMENT ON EXTENSION btree_gist IS 'support for indexing common datatypes in GiST';


--
-- Name: record_order_status(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.record_order_status() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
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


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: cars; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cars (
    id bigint NOT NULL,
    owner_id bigint NOT NULL,
    plate character varying(12) NOT NULL,
    make character varying(60) NOT NULL,
    model character varying(60) NOT NULL,
    production_year smallint NOT NULL,
    mileage integer NOT NULL,
    CONSTRAINT cars_mileage_check CHECK ((mileage >= 0)),
    CONSTRAINT cars_plate_uppercase_check CHECK (((plate)::text = upper((plate)::text))),
    CONSTRAINT cars_production_year_check CHECK (((production_year >= 1900) AND (production_year <= 2100)))
);


--
-- Name: cars_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.cars ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.cars_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: estimate_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.estimate_items (
    id bigint NOT NULL,
    order_id bigint NOT NULL,
    "position" smallint NOT NULL,
    label character varying(160) NOT NULL,
    amount integer NOT NULL,
    decision character varying(20) NOT NULL,
    CONSTRAINT estimate_items_amount_check CHECK ((amount >= 0)),
    CONSTRAINT estimate_items_decision_check CHECK (((decision)::text = ANY ((ARRAY['agreed'::character varying, 'pending'::character varying, 'declined'::character varying])::text[])))
);


--
-- Name: estimate_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.estimate_items ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.estimate_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: estimates; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.estimates (
    order_id bigint NOT NULL,
    note text DEFAULT ''::text NOT NULL,
    sent_at timestamp with time zone,
    updated_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: opening_hours; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.opening_hours (
    weekday smallint NOT NULL,
    opens_at time without time zone NOT NULL,
    closes_at time without time zone NOT NULL,
    CONSTRAINT opening_hours_full_hours_check CHECK ((((EXTRACT(epoch FROM opens_at) % (3600)::numeric) = (0)::numeric) AND ((EXTRACT(epoch FROM closes_at) % (3600)::numeric) = (0)::numeric))),
    CONSTRAINT opening_hours_order_check CHECK ((closes_at > opens_at)),
    CONSTRAINT opening_hours_weekday_check CHECK (((weekday >= 1) AND (weekday <= 7)))
);


--
-- Name: order_photos; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.order_photos (
    id bigint NOT NULL,
    order_id bigint NOT NULL,
    uploaded_by bigint,
    path character varying(255) NOT NULL,
    alt character varying(255) NOT NULL,
    created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: order_photos_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.order_photos ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.order_photos_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: order_status_history; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.order_status_history (
    id bigint NOT NULL,
    order_id bigint NOT NULL,
    status character varying(20) NOT NULL,
    changed_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT order_status_history_status_check CHECK (((status)::text = ANY ((ARRAY['planned'::character varying, 'in_progress'::character varying, 'waiting'::character varying, 'ready'::character varying, 'picked_up'::character varying, 'cancelled'::character varying])::text[])))
);


--
-- Name: order_status_history_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.order_status_history ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.order_status_history_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: orders; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.orders (
    id bigint NOT NULL,
    car_id bigint NOT NULL,
    service_id bigint NOT NULL,
    station_id bigint NOT NULL,
    mechanic_id bigint,
    starts_at timestamp with time zone NOT NULL,
    ends_at timestamp with time zone NOT NULL,
    status character varying(20) DEFAULT 'planned'::character varying NOT NULL,
    issue text DEFAULT ''::text NOT NULL,
    confirmed_at timestamp with time zone,
    created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT orders_full_hours_check CHECK ((((EXTRACT(epoch FROM starts_at) % (3600)::numeric) = (0)::numeric) AND ((EXTRACT(epoch FROM ends_at) % (3600)::numeric) = (0)::numeric))),
    CONSTRAINT orders_status_check CHECK (((status)::text = ANY ((ARRAY['planned'::character varying, 'in_progress'::character varying, 'waiting'::character varying, 'ready'::character varying, 'picked_up'::character varying, 'cancelled'::character varying])::text[]))),
    CONSTRAINT orders_time_order_check CHECK ((ends_at > starts_at))
);


--
-- Name: orders_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.orders ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.orders_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: services; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.services (
    id bigint NOT NULL,
    name character varying(120) NOT NULL,
    short_name character varying(30) NOT NULL,
    description text NOT NULL,
    station_type character varying(20) NOT NULL,
    base_price integer NOT NULL,
    duration_minutes smallint NOT NULL,
    is_featured boolean DEFAULT false NOT NULL,
    CONSTRAINT services_base_price_check CHECK ((base_price >= 0)),
    CONSTRAINT services_duration_check CHECK ((duration_minutes > 0)),
    CONSTRAINT services_station_type_check CHECK (((station_type)::text = ANY ((ARRAY['lift'::character varying, 'alignment'::character varying, 'tyres'::character varying])::text[])))
);


--
-- Name: services_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.services ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.services_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: stations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.stations (
    id bigint NOT NULL,
    number smallint NOT NULL,
    type character varying(20) NOT NULL,
    CONSTRAINT stations_number_check CHECK ((number > 0)),
    CONSTRAINT stations_type_check CHECK (((type)::text = ANY ((ARRAY['lift'::character varying, 'alignment'::character varying, 'tyres'::character varying])::text[])))
);


--
-- Name: stations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.stations ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.stations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: users; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.users (
    id bigint NOT NULL,
    name character varying(120) NOT NULL,
    email character varying(255) NOT NULL,
    phone character varying(20) NOT NULL,
    password_hash character varying(255),
    role character varying(20) NOT NULL,
    created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    is_blocked boolean DEFAULT false NOT NULL,
    auth_version integer DEFAULT 0 NOT NULL,
    CONSTRAINT users_auth_version_check CHECK ((auth_version >= 0)),
    CONSTRAINT users_role_check CHECK (((role)::text = ANY ((ARRAY['client'::character varying, 'mechanic'::character varying, 'admin'::character varying])::text[])))
);


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.users ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: v_estimate_totals; Type: VIEW; Schema: public; Owner: -
--

CREATE VIEW public.v_estimate_totals AS
SELECT
    NULL::bigint AS order_id,
    NULL::bigint AS total,
    NULL::bigint AS pending,
    NULL::bigint AS declined,
    NULL::text AS state;


--
-- Name: v_monthly_revenue; Type: VIEW; Schema: public; Owner: -
--

CREATE VIEW public.v_monthly_revenue AS
 SELECT (date_trunc('month'::text, (orders.starts_at AT TIME ZONE 'Europe/Warsaw'::text)))::date AS month,
    (count(*) FILTER (WHERE ((orders.status)::text = 'picked_up'::text)))::integer AS completed_orders,
    (COALESCE(sum(totals.total) FILTER (WHERE ((orders.status)::text = 'picked_up'::text)), (0)::numeric))::bigint AS revenue,
    (COALESCE(round(avg(COALESCE(totals.total, (0)::bigint)) FILTER (WHERE ((orders.status)::text = 'picked_up'::text))), (0)::numeric))::bigint AS average_order,
    (count(*) FILTER (WHERE ((orders.status)::text = 'cancelled'::text)))::integer AS cancelled_orders
   FROM (public.orders
     LEFT JOIN public.v_estimate_totals totals ON ((totals.order_id = orders.id)))
  GROUP BY ((date_trunc('month'::text, (orders.starts_at AT TIME ZONE 'Europe/Warsaw'::text)))::date);


--
-- Data for Name: cars; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.cars (id, owner_id, plate, make, model, production_year, mileage) FROM stdin;
1	1	KR 4X21B	Toyota	Corolla	2019	84200
2	2	KR 7T331	Toyota	Yaris	2017	96400
3	2	KR 2RE45	Renault	Megane	2014	171300
4	3	KWI 5520	Škoda	Octavia	2016	178900
5	4	KR 8HH20	VW	Golf	2018	103700
6	5	KR 9LM02	Škoda	Fabia	2015	122500
7	6	KWI 1203	Kia	Ceed	2020	61800
8	7	KRA 22041	Ford	Focus	2013	189600
9	8	KMY 0591	Opel	Astra	2012	204100
10	9	KR 1PL86	VW	Passat	2014	216800
11	10	KR 3MN10	Audi	A4	2016	154300
12	11	KR 5PK10	Renault	Kangoo	2019	142600
13	11	KR 5PK11	Citroën	Berlingo	2021	88900
14	12	KR 6JZ18	Honda	Jazz	2011	133200
15	13	KWI 7704	Mazda	3	2018	79500
\.


--
-- Data for Name: estimate_items; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.estimate_items (id, order_id, "position", label, amount, decision) FROM stdin;
1	1690	1	Wymiana i wyważenie 4 kół	16000	agreed
2	1811	1	Wymiana i wyważenie 4 kół	16000	agreed
3	2465	1	Wymiana i wyważenie 4 kół	16000	agreed
4	2467	1	Klocki hamulcowe przód	32000	agreed
5	2467	2	Robocizna 1,5 h	18000	agreed
6	2467	3	Tarcze przód i 0,5 h	41000	agreed
7	2468	1	Zestaw rozrządu z pompą wody	85000	agreed
8	2468	2	Robocizna 5 h	60000	agreed
9	2472	1	Zestaw sprzęgła	98000	agreed
10	2472	2	Robocizna 3 h	36000	agreed
11	2476	1	Wymiana i wyważenie 4 kół	16000	agreed
12	2477	1	Amortyzatory przód, 2 szt.	64000	agreed
13	2477	2	Robocizna 3 h	36000	agreed
14	2479	1	Geometria kół	18000	agreed
15	2479	2	Końcówki drążków, 2 szt.	26000	declined
16	2481	1	Klocki hamulcowe przód	32000	agreed
17	2481	2	Robocizna 1,5 h	18000	agreed
18	2481	3	Tarcze przód i 0,5 h	41000	pending
19	2488	1	Czujnik ABS, lewy przód	22000	agreed
20	2488	2	Robocizna 1 h	12000	agreed
21	1577	1	Wymiana oleju i filtrów	28900	agreed
22	1862	1	Serwis klimatyzacji	21900	agreed
23	2257	1	Wymiana oleju i filtrów	28900	agreed
24	2459	1	Wymiana oleju i filtrów	28900	agreed
25	2460	1	Diagnostyka komputerowa	14900	agreed
26	2463	1	Diagnostyka komputerowa	14900	agreed
27	2474	1	Wymiana oleju i filtrów	28900	agreed
28	2483	1	Serwis klimatyzacji	21900	agreed
29	2485	1	Diagnostyka komputerowa	14900	agreed
30	2486	1	Geometria kół	18000	agreed
31	2490	1	Wymiana oleju i filtrów	28900	agreed
32	2493	1	Geometria kół	18000	agreed
33	2461	1	Wymiana oleju i filtrów	28900	agreed
34	2462	1	Wymiana opon	16000	agreed
35	2464	1	Geometria kół	18000	agreed
36	2466	1	Diagnostyka komputerowa	14900	agreed
37	2494	1	Wymiana opon	16000	agreed
38	2495	1	Serwis klimatyzacji	21900	agreed
39	2496	1	Geometria kół	18000	agreed
40	2497	1	Hamulce: klocki przód	32000	agreed
41	1880	1	Naprawa układu wydechowego	45000	agreed
42	1440	1	Wymiana oleju i filtrów	28900	agreed
43	2140	1	Sprzęgło	134000	agreed
44	1460	1	Serwis klimatyzacji	21900	agreed
45	2160	1	Amortyzatory	100000	agreed
46	1720	1	Naprawa układu wydechowego	45000	agreed
47	1480	1	Hamulce: klocki przód	32000	agreed
48	2180	1	Czujnik ABS	34000	agreed
49	1740	1	Geometria kół	18000	agreed
50	1760	1	Wymiana oleju i filtrów	28900	agreed
51	1320	1	Hamulce: klocki przód	32000	agreed
52	2020	1	Czujnik ABS	34000	agreed
53	1780	1	Serwis klimatyzacji	21900	agreed
54	1340	1	Sprzęgło	134000	agreed
55	2040	1	Naprawa układu wydechowego	45000	agreed
56	1360	1	Amortyzatory	100000	agreed
57	2060	1	Geometria kół	18000	agreed
58	1620	1	Serwis klimatyzacji	21900	agreed
59	2320	1	Amortyzatory	100000	agreed
60	1380	1	Czujnik ABS	34000	agreed
61	2080	1	Wymiana oleju i filtrów	28900	agreed
62	1640	1	Hamulce: klocki przód	32000	agreed
63	2340	1	Czujnik ABS	34000	agreed
64	1660	1	Sprzęgło	134000	agreed
65	2360	1	Naprawa układu wydechowego	45000	agreed
66	1220	1	Czujnik ABS	34000	agreed
67	1920	1	Wymiana oleju i filtrów	28900	agreed
68	1680	1	Amortyzatory	100000	agreed
69	2380	1	Geometria kół	18000	agreed
70	1240	1	Naprawa układu wydechowego	45000	agreed
71	1940	1	Serwis klimatyzacji	21900	agreed
72	1260	1	Geometria kół	18000	agreed
73	1960	1	Hamulce: klocki przód	32000	agreed
74	1520	1	Amortyzatory	100000	agreed
75	2220	1	Geometria kół	18000	agreed
76	1280	1	Wymiana oleju i filtrów	28900	agreed
77	1980	1	Sprzęgło	134000	agreed
78	1540	1	Czujnik ABS	34000	agreed
79	2240	1	Wymiana oleju i filtrów	28900	agreed
80	1560	1	Naprawa układu wydechowego	45000	agreed
81	2260	1	Serwis klimatyzacji	21900	agreed
82	1820	1	Sprzęgło	134000	agreed
83	1580	1	Geometria kół	18000	agreed
84	2280	1	Hamulce: klocki przód	32000	agreed
85	1840	1	Amortyzatory	100000	agreed
86	1860	1	Czujnik ABS	34000	agreed
87	1420	1	Geometria kół	18000	agreed
88	2120	1	Hamulce: klocki przód	32000	agreed
\.


--
-- Data for Name: estimates; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.estimates (order_id, note, sent_at, updated_at) FROM stdin;
1577		2026-05-08 16:10:00+02	2026-05-08 16:10:00+02
1690		2026-06-04 12:35:00+02	2026-06-04 12:35:00+02
1811		2026-07-13 15:02:00+02	2026-07-13 15:02:00+02
1862		2026-07-24 18:20:00+02	2026-07-24 18:20:00+02
2257		2026-11-05 20:41:00+01	2026-11-05 20:41:00+01
2459		2026-12-23 13:15:00+01	2026-12-23 13:15:00+01
2460		2026-12-23 17:48:00+01	2026-12-23 17:48:00+01
2463		2026-12-24 09:05:00+01	2026-12-24 09:05:00+01
2465		2026-12-24 11:30:00+01	2026-12-24 11:30:00+01
2467		2026-12-25 10:12:00+01	2026-12-25 10:12:00+01
2468		2026-12-24 12:40:00+01	2026-12-24 12:40:00+01
2472		\N	2026-12-28 08:50:00+01
2474		2026-12-24 18:22:00+01	2026-12-24 18:22:00+01
2476		2026-12-24 19:37:00+01	2026-12-24 19:37:00+01
2477		2026-12-26 08:14:00+01	2026-12-26 08:14:00+01
2479	Końcówki drążków mają luz. Warto je wymienić przy najbliższej wizycie i ustawić geometrię ponownie.	2026-12-28 08:35:00+01	2026-12-28 08:35:00+01
2481	Tarcze przednie mają 20,4 mm przy minimum 21 mm. Zalecam wymianę razem z klockami, inaczej nowe klocki szybko się zużyją.	2026-12-28 10:26:00+01	2026-12-28 10:26:00+01
2483		2026-12-26 16:09:00+01	2026-12-26 16:09:00+01
2485	Po odczycie błędów dopiszę części i robociznę.	\N	2026-12-28 10:05:00+01
2486		2026-12-25 09:27:00+01	2026-12-25 09:27:00+01
2488		2026-12-25 12:51:00+01	2026-12-25 12:51:00+01
2490		2026-12-25 14:33:00+01	2026-12-25 14:33:00+01
2493		2026-12-28 07:58:00+01	2026-12-28 07:58:00+01
2461		2026-12-25 15:00:00+01	2026-12-25 15:00:00+01
2462		2026-12-25 15:00:00+01	2026-12-25 15:00:00+01
2464		2026-12-25 15:00:00+01	2026-12-25 15:00:00+01
2466		2026-12-25 15:00:00+01	2026-12-25 15:00:00+01
2494		2026-12-27 15:00:00+01	2026-12-27 15:00:00+01
2495		2026-12-27 15:00:00+01	2026-12-27 15:00:00+01
2496		2026-12-27 15:00:00+01	2026-12-27 15:00:00+01
2497		2026-12-27 15:00:00+01	2026-12-27 15:00:00+01
1880		2026-06-25 15:00:00+02	2026-06-25 15:00:00+02
1440		2026-02-15 15:00:00+01	2026-02-15 15:00:00+01
2140		2026-09-13 15:00:00+02	2026-09-13 15:00:00+02
1460		2026-02-19 15:00:00+01	2026-02-19 15:00:00+01
2160		2026-09-20 15:00:00+02	2026-09-20 15:00:00+02
1720		2026-05-07 15:00:00+02	2026-05-07 15:00:00+02
1480		2026-02-25 15:00:00+01	2026-02-25 15:00:00+01
2180		2026-09-27 15:00:00+02	2026-09-27 15:00:00+02
1740		2026-05-13 15:00:00+02	2026-05-13 15:00:00+02
1760		2026-05-19 15:00:00+02	2026-05-19 15:00:00+02
1320		2026-01-07 15:00:00+01	2026-01-07 15:00:00+01
2020		2026-08-09 15:00:00+02	2026-08-09 15:00:00+02
1780		2026-05-25 15:00:00+02	2026-05-25 15:00:00+02
1340		2026-01-13 15:00:00+01	2026-01-13 15:00:00+01
2040		2026-08-13 15:00:00+02	2026-08-13 15:00:00+02
1360		2026-01-19 15:00:00+01	2026-01-19 15:00:00+01
2060		2026-08-19 15:00:00+02	2026-08-19 15:00:00+02
1620		2026-04-07 15:00:00+02	2026-04-07 15:00:00+02
2320		2026-11-08 15:00:00+01	2026-11-08 15:00:00+01
1380		2026-01-25 15:00:00+01	2026-01-25 15:00:00+01
2080		2026-08-25 15:00:00+02	2026-08-25 15:00:00+02
1640		2026-04-13 15:00:00+02	2026-04-13 15:00:00+02
2340		2026-11-15 15:00:00+01	2026-11-15 15:00:00+01
1660		2026-04-19 15:00:00+02	2026-04-19 15:00:00+02
2360		2026-11-19 15:00:00+01	2026-11-19 15:00:00+01
1220		2025-12-07 15:00:00+01	2025-12-07 15:00:00+01
1920		2026-07-07 15:00:00+02	2026-07-07 15:00:00+02
1680		2026-04-26 15:00:00+02	2026-04-26 15:00:00+02
2380		2026-11-25 15:00:00+01	2026-11-25 15:00:00+01
1240		2025-12-14 15:00:00+01	2025-12-14 15:00:00+01
1940		2026-07-13 15:00:00+02	2026-07-13 15:00:00+02
1260		2025-12-21 15:00:00+01	2025-12-21 15:00:00+01
1960		2026-07-19 15:00:00+02	2026-07-19 15:00:00+02
1520		2026-03-08 15:00:00+01	2026-03-08 15:00:00+01
2220		2026-10-07 15:00:00+02	2026-10-07 15:00:00+02
1280		2025-12-25 15:00:00+01	2025-12-25 15:00:00+01
1980		2026-07-26 15:00:00+02	2026-07-26 15:00:00+02
1540		2026-03-15 15:00:00+01	2026-03-15 15:00:00+01
2240		2026-10-13 15:00:00+02	2026-10-13 15:00:00+02
1560		2026-03-19 15:00:00+01	2026-03-19 15:00:00+01
2260		2026-10-19 15:00:00+02	2026-10-19 15:00:00+02
1820		2026-06-07 15:00:00+02	2026-06-07 15:00:00+02
1580		2026-03-25 15:00:00+01	2026-03-25 15:00:00+01
2280		2026-10-25 15:00:00+01	2026-10-25 15:00:00+01
1840		2026-06-14 15:00:00+02	2026-06-14 15:00:00+02
1860		2026-06-21 15:00:00+02	2026-06-21 15:00:00+02
1420		2026-02-08 15:00:00+01	2026-02-08 15:00:00+01
2120		2026-09-07 15:00:00+02	2026-09-07 15:00:00+02
\.


--
-- Data for Name: opening_hours; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.opening_hours (weekday, opens_at, closes_at) FROM stdin;
1	07:00:00	18:00:00
2	07:00:00	18:00:00
3	07:00:00	18:00:00
4	07:00:00	18:00:00
5	07:00:00	18:00:00
6	08:00:00	14:00:00
\.


--
-- Data for Name: order_photos; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.order_photos (id, order_id, uploaded_by, path, alt, created_at) FROM stdin;
1	2481	1	/images/issue-mechanic.jpg	Mechanik przy aucie na hali	2026-12-26 14:05:00+01
2	2481	14	/images/issue-lift.jpg	Zawieszenie auta na podnośniku	2026-12-28 10:24:00+01
\.


--
-- Data for Name: order_status_history; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.order_status_history (id, order_id, status, changed_at) FROM stdin;
1	1220	planned	2025-12-05 14:00:00+01
2	1210	planned	2025-12-08 10:00:00+01
3	1220	in_progress	2025-12-08 14:00:00+01
4	1220	ready	2025-12-08 15:00:00+01
5	1220	picked_up	2025-12-08 16:00:00+01
6	1210	cancelled	2025-12-10 10:00:00+01
7	1240	planned	2025-12-12 14:00:00+01
8	1240	in_progress	2025-12-15 14:00:00+01
9	1240	ready	2025-12-15 16:00:00+01
10	1240	picked_up	2025-12-15 17:00:00+01
11	1260	planned	2025-12-19 14:00:00+01
12	1260	in_progress	2025-12-22 14:00:00+01
13	1260	ready	2025-12-22 15:00:00+01
14	1260	picked_up	2025-12-22 16:00:00+01
15	1280	planned	2025-12-23 14:00:00+01
16	1280	in_progress	2025-12-26 14:00:00+01
17	1280	ready	2025-12-26 15:00:00+01
18	1280	picked_up	2025-12-26 16:00:00+01
19	1320	planned	2026-01-05 14:00:00+01
20	1320	in_progress	2026-01-08 14:00:00+01
21	1320	ready	2026-01-08 16:00:00+01
22	1320	picked_up	2026-01-08 17:00:00+01
23	1340	planned	2026-01-11 14:00:00+01
24	1340	in_progress	2026-01-14 14:00:00+01
25	1340	ready	2026-01-14 17:00:00+01
26	1340	picked_up	2026-01-14 18:00:00+01
27	1360	planned	2026-01-17 14:00:00+01
28	1360	in_progress	2026-01-20 14:00:00+01
29	1360	ready	2026-01-20 17:00:00+01
30	1360	picked_up	2026-01-20 18:00:00+01
31	1380	planned	2026-01-23 14:00:00+01
32	1380	in_progress	2026-01-26 14:00:00+01
33	1380	ready	2026-01-26 15:00:00+01
34	1380	picked_up	2026-01-26 16:00:00+01
35	1420	planned	2026-02-06 14:00:00+01
36	1410	planned	2026-02-08 10:00:00+01
37	1420	in_progress	2026-02-09 14:00:00+01
38	1420	ready	2026-02-09 15:00:00+01
39	1420	picked_up	2026-02-09 16:00:00+01
40	1410	cancelled	2026-02-10 10:00:00+01
41	1440	planned	2026-02-13 14:00:00+01
42	1440	in_progress	2026-02-16 14:00:00+01
43	1440	ready	2026-02-16 15:00:00+01
44	1440	picked_up	2026-02-16 16:00:00+01
45	1460	planned	2026-02-17 14:00:00+01
46	1460	in_progress	2026-02-20 14:00:00+01
47	1460	ready	2026-02-20 16:00:00+01
48	1460	picked_up	2026-02-20 17:00:00+01
49	1480	planned	2026-02-23 14:00:00+01
50	1480	in_progress	2026-02-26 14:00:00+01
51	1480	ready	2026-02-26 16:00:00+01
52	1480	picked_up	2026-02-26 17:00:00+01
53	1520	planned	2026-03-06 14:00:00+01
54	1520	in_progress	2026-03-09 14:00:00+01
55	1520	ready	2026-03-09 17:00:00+01
56	1520	picked_up	2026-03-09 18:00:00+01
57	1540	planned	2026-03-13 14:00:00+01
58	1540	in_progress	2026-03-16 14:00:00+01
59	1540	ready	2026-03-16 15:00:00+01
60	1540	picked_up	2026-03-16 16:00:00+01
61	1560	planned	2026-03-17 14:00:00+01
62	1560	in_progress	2026-03-20 14:00:00+01
63	1560	ready	2026-03-20 16:00:00+01
64	1560	picked_up	2026-03-20 17:00:00+01
65	1580	planned	2026-03-23 14:00:00+01
66	1580	in_progress	2026-03-26 14:00:00+01
67	1580	ready	2026-03-26 15:00:00+01
68	1580	picked_up	2026-03-26 16:00:00+01
69	1620	planned	2026-04-05 14:00:00+02
70	1620	in_progress	2026-04-08 14:00:00+02
71	1620	ready	2026-04-08 16:00:00+02
72	1620	picked_up	2026-04-08 17:00:00+02
73	1610	planned	2026-04-10 10:00:00+02
74	1640	planned	2026-04-11 14:00:00+02
75	1610	cancelled	2026-04-12 10:00:00+02
76	1640	in_progress	2026-04-14 14:00:00+02
77	1640	ready	2026-04-14 16:00:00+02
78	1640	picked_up	2026-04-14 17:00:00+02
79	1660	planned	2026-04-17 14:00:00+02
80	1660	in_progress	2026-04-20 14:00:00+02
81	1660	ready	2026-04-20 17:00:00+02
82	1660	picked_up	2026-04-20 18:00:00+02
83	1680	planned	2026-04-24 14:00:00+02
84	1680	in_progress	2026-04-27 14:00:00+02
85	1680	ready	2026-04-27 17:00:00+02
86	1680	picked_up	2026-04-27 18:00:00+02
87	1720	planned	2026-05-05 14:00:00+02
88	1577	planned	2026-05-06 09:00:00+02
89	1720	in_progress	2026-05-08 14:00:00+02
90	1720	ready	2026-05-08 16:00:00+02
91	1720	picked_up	2026-05-08 17:00:00+02
92	1577	in_progress	2026-05-09 09:00:00+02
93	1577	ready	2026-05-09 10:00:00+02
94	1577	picked_up	2026-05-09 11:00:00+02
95	1740	planned	2026-05-11 14:00:00+02
96	1740	in_progress	2026-05-14 14:00:00+02
97	1740	ready	2026-05-14 15:00:00+02
98	1740	picked_up	2026-05-14 16:00:00+02
99	1760	planned	2026-05-17 14:00:00+02
100	1760	in_progress	2026-05-20 14:00:00+02
101	1760	ready	2026-05-20 15:00:00+02
102	1760	picked_up	2026-05-20 16:00:00+02
103	1780	planned	2026-05-23 14:00:00+02
104	1780	in_progress	2026-05-26 14:00:00+02
105	1780	ready	2026-05-26 16:00:00+02
106	1780	picked_up	2026-05-26 17:00:00+02
107	1690	planned	2026-06-03 10:00:00+02
108	1820	planned	2026-06-05 14:00:00+02
109	1690	in_progress	2026-06-06 10:00:00+02
110	1690	ready	2026-06-06 12:00:00+02
111	1690	picked_up	2026-06-06 13:00:00+02
112	1810	planned	2026-06-08 10:00:00+02
113	1820	in_progress	2026-06-08 14:00:00+02
114	1820	ready	2026-06-08 17:00:00+02
115	1820	picked_up	2026-06-08 18:00:00+02
116	1704	planned	2026-06-10 08:00:00+02
117	1810	cancelled	2026-06-10 10:00:00+02
118	1704	cancelled	2026-06-12 08:00:00+02
119	1840	planned	2026-06-12 14:00:00+02
120	1840	in_progress	2026-06-15 14:00:00+02
121	1840	ready	2026-06-15 17:00:00+02
122	1840	picked_up	2026-06-15 18:00:00+02
123	1860	planned	2026-06-19 14:00:00+02
124	1860	in_progress	2026-06-22 14:00:00+02
125	1860	ready	2026-06-22 15:00:00+02
126	1860	picked_up	2026-06-22 16:00:00+02
127	1880	planned	2026-06-23 14:00:00+02
128	1880	in_progress	2026-06-26 14:00:00+02
129	1880	ready	2026-06-26 16:00:00+02
130	1880	picked_up	2026-06-26 17:00:00+02
131	1920	planned	2026-07-05 14:00:00+02
132	1920	in_progress	2026-07-08 14:00:00+02
133	1920	ready	2026-07-08 15:00:00+02
134	1920	picked_up	2026-07-08 16:00:00+02
135	1811	planned	2026-07-11 07:00:00+02
136	1940	planned	2026-07-11 14:00:00+02
137	1811	in_progress	2026-07-14 07:00:00+02
138	1811	ready	2026-07-14 09:00:00+02
139	1811	picked_up	2026-07-14 10:00:00+02
140	1940	in_progress	2026-07-14 14:00:00+02
141	1940	ready	2026-07-14 16:00:00+02
142	1940	picked_up	2026-07-14 17:00:00+02
143	1960	planned	2026-07-17 14:00:00+02
144	1960	in_progress	2026-07-20 14:00:00+02
145	1960	ready	2026-07-20 16:00:00+02
146	1960	picked_up	2026-07-20 17:00:00+02
147	1980	planned	2026-07-24 14:00:00+02
148	1862	planned	2026-07-24 17:20:00+02
149	1980	in_progress	2026-07-27 14:00:00+02
150	1980	ready	2026-07-27 17:00:00+02
151	1980	picked_up	2026-07-27 18:00:00+02
152	1862	in_progress	2026-07-28 11:00:00+02
153	1862	ready	2026-07-28 13:00:00+02
154	1862	picked_up	2026-07-28 14:00:00+02
155	2020	planned	2026-08-07 14:00:00+02
156	2010	planned	2026-08-08 10:00:00+02
157	2010	cancelled	2026-08-10 10:00:00+02
158	2020	in_progress	2026-08-10 14:00:00+02
159	2020	ready	2026-08-10 15:00:00+02
160	2020	picked_up	2026-08-10 16:00:00+02
161	2040	planned	2026-08-11 14:00:00+02
162	2040	in_progress	2026-08-14 14:00:00+02
163	2040	ready	2026-08-14 16:00:00+02
164	2040	picked_up	2026-08-14 17:00:00+02
165	2060	planned	2026-08-17 14:00:00+02
166	2060	in_progress	2026-08-20 14:00:00+02
167	2060	ready	2026-08-20 15:00:00+02
168	2060	picked_up	2026-08-20 16:00:00+02
169	2080	planned	2026-08-23 14:00:00+02
170	2080	in_progress	2026-08-26 14:00:00+02
171	2080	ready	2026-08-26 15:00:00+02
172	2080	picked_up	2026-08-26 16:00:00+02
173	2120	planned	2026-09-05 14:00:00+02
174	2120	in_progress	2026-09-08 14:00:00+02
175	2120	ready	2026-09-08 16:00:00+02
176	2120	picked_up	2026-09-08 17:00:00+02
177	2140	planned	2026-09-11 14:00:00+02
178	2140	in_progress	2026-09-14 14:00:00+02
179	2140	ready	2026-09-14 17:00:00+02
180	2140	picked_up	2026-09-14 18:00:00+02
181	2160	planned	2026-09-18 14:00:00+02
182	2160	in_progress	2026-09-21 14:00:00+02
183	2160	ready	2026-09-21 17:00:00+02
184	2160	picked_up	2026-09-21 18:00:00+02
185	2180	planned	2026-09-25 14:00:00+02
186	2180	in_progress	2026-09-28 14:00:00+02
187	2180	ready	2026-09-28 15:00:00+02
188	2180	picked_up	2026-09-28 16:00:00+02
189	2220	planned	2026-10-05 14:00:00+02
190	2220	in_progress	2026-10-08 14:00:00+02
191	2220	ready	2026-10-08 15:00:00+02
192	2220	picked_up	2026-10-08 16:00:00+02
193	2210	planned	2026-10-09 10:00:00+02
194	2210	cancelled	2026-10-11 10:00:00+02
195	2240	planned	2026-10-11 14:00:00+02
196	2240	in_progress	2026-10-14 14:00:00+02
197	2240	ready	2026-10-14 15:00:00+02
198	2240	picked_up	2026-10-14 16:00:00+02
199	2260	planned	2026-10-17 14:00:00+02
200	2260	in_progress	2026-10-20 14:00:00+02
201	2260	ready	2026-10-20 16:00:00+02
202	2260	picked_up	2026-10-20 17:00:00+02
203	2280	planned	2026-10-23 14:00:00+02
204	2280	in_progress	2026-10-26 14:00:00+01
205	2280	ready	2026-10-26 16:00:00+01
206	2280	picked_up	2026-10-26 17:00:00+01
207	2257	planned	2026-11-04 09:00:00+01
208	2320	planned	2026-11-06 14:00:00+01
209	2257	in_progress	2026-11-07 09:00:00+01
210	2257	ready	2026-11-07 10:00:00+01
211	2257	picked_up	2026-11-07 11:00:00+01
212	2320	in_progress	2026-11-09 14:00:00+01
213	2320	ready	2026-11-09 17:00:00+01
214	2320	picked_up	2026-11-09 18:00:00+01
215	2340	planned	2026-11-13 14:00:00+01
216	2340	in_progress	2026-11-16 14:00:00+01
217	2340	ready	2026-11-16 15:00:00+01
218	2340	picked_up	2026-11-16 16:00:00+01
219	2360	planned	2026-11-17 14:00:00+01
220	2360	in_progress	2026-11-20 14:00:00+01
221	2360	ready	2026-11-20 16:00:00+01
222	2360	picked_up	2026-11-20 17:00:00+01
223	2380	planned	2026-11-23 14:00:00+01
224	2380	in_progress	2026-11-26 14:00:00+01
225	2380	ready	2026-11-26 15:00:00+01
226	2380	picked_up	2026-11-26 16:00:00+01
227	2459	planned	2026-12-21 07:00:00+01
228	2460	planned	2026-12-21 13:00:00+01
229	2465	planned	2026-12-22 08:00:00+01
230	2467	planned	2026-12-22 09:00:00+01
231	2463	planned	2026-12-22 10:00:00+01
232	2461	planned	2026-12-23 08:00:00+01
233	2462	planned	2026-12-23 08:00:00+01
234	2464	planned	2026-12-23 09:00:00+01
235	2466	planned	2026-12-23 11:00:00+01
236	2459	in_progress	2026-12-24 07:00:00+01
237	2459	ready	2026-12-24 08:00:00+01
238	2459	picked_up	2026-12-24 09:00:00+01
239	2468	planned	2026-12-24 11:40:00+01
240	2460	in_progress	2026-12-24 13:00:00+01
241	2460	ready	2026-12-24 14:00:00+01
242	2460	picked_up	2026-12-24 15:00:00+01
243	2474	planned	2026-12-24 17:22:00+01
244	2476	planned	2026-12-24 18:37:00+01
245	2465	in_progress	2026-12-25 08:00:00+01
246	2479	planned	2026-12-25 08:00:00+01
247	2486	planned	2026-12-25 08:27:00+01
248	2467	in_progress	2026-12-25 09:00:00+01
249	2463	in_progress	2026-12-25 10:00:00+01
250	2465	ready	2026-12-25 10:00:00+01
251	2485	planned	2026-12-25 10:00:00+01
252	2463	ready	2026-12-25 11:00:00+01
253	2465	picked_up	2026-12-25 11:00:00+01
254	2467	ready	2026-12-25 11:00:00+01
255	2483	planned	2026-12-25 11:00:00+01
256	2488	planned	2026-12-25 11:51:00+01
257	2463	picked_up	2026-12-25 12:00:00+01
258	2467	picked_up	2026-12-25 12:00:00+01
259	2490	planned	2026-12-25 13:33:00+01
260	2472	planned	2026-12-25 14:00:00+01
261	2477	planned	2026-12-25 15:00:00+01
262	2461	in_progress	2026-12-26 08:00:00+01
263	2462	in_progress	2026-12-26 08:00:00+01
264	2461	ready	2026-12-26 09:00:00+01
265	2464	in_progress	2026-12-26 09:00:00+01
266	2461	picked_up	2026-12-26 10:00:00+01
267	2462	ready	2026-12-26 10:00:00+01
268	2464	ready	2026-12-26 10:00:00+01
269	2462	picked_up	2026-12-26 11:00:00+01
270	2464	picked_up	2026-12-26 11:00:00+01
271	2466	in_progress	2026-12-26 11:00:00+01
272	2466	ready	2026-12-26 12:00:00+01
273	2466	picked_up	2026-12-26 13:00:00+01
274	2481	planned	2026-12-26 14:05:00+01
275	2493	planned	2026-12-27 10:00:00+01
276	2494	planned	2026-12-27 12:00:00+01
277	2495	planned	2026-12-27 12:00:00+01
278	2496	planned	2026-12-27 12:00:00+01
279	2497	planned	2026-12-27 12:00:00+01
280	2468	in_progress	2026-12-28 07:00:00+01
281	2474	in_progress	2026-12-28 07:00:00+01
282	2476	in_progress	2026-12-28 07:00:00+01
283	2474	ready	2026-12-28 08:00:00+01
284	2479	in_progress	2026-12-28 08:00:00+01
285	2476	ready	2026-12-28 09:00:00+01
286	2479	ready	2026-12-28 09:00:00+01
287	2481	in_progress	2026-12-28 09:04:00+01
288	2485	in_progress	2026-12-28 10:00:00+01
289	2481	waiting	2026-12-28 10:25:00+01
\.


--
-- Data for Name: orders; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.orders (id, car_id, service_id, station_id, mechanic_id, starts_at, ends_at, status, issue, confirmed_at, created_at) FROM stdin;
1577	4	1	2	15	2026-05-09 09:00:00+02	2026-05-09 10:00:00+02	picked_up		2026-05-06 09:20:00+02	2026-05-06 09:00:00+02
1690	5	6	4	15	2026-06-06 10:00:00+02	2026-06-06 12:00:00+02	picked_up		2026-06-03 10:20:00+02	2026-06-03 10:00:00+02
1704	1	2	4	\N	2026-06-13 08:00:00+02	2026-06-13 09:00:00+02	cancelled		2026-06-10 08:20:00+02	2026-06-10 08:00:00+02
1811	12	6	4	15	2026-07-14 07:00:00+02	2026-07-14 09:00:00+02	picked_up		2026-07-11 07:20:00+02	2026-07-11 07:00:00+02
1862	1	3	2	14	2026-07-28 11:00:00+02	2026-07-28 13:00:00+02	picked_up		2026-07-24 17:40:00+02	2026-07-24 17:20:00+02
2257	1	1	2	15	2026-11-07 09:00:00+01	2026-11-07 10:00:00+01	picked_up		2026-11-04 09:20:00+01	2026-11-04 09:00:00+01
2459	13	1	2	15	2026-12-24 07:00:00+01	2026-12-24 08:00:00+01	picked_up		2026-12-21 07:20:00+01	2026-12-21 07:00:00+01
2460	8	2	4	15	2026-12-24 13:00:00+01	2026-12-24 14:00:00+01	picked_up		2026-12-21 13:20:00+01	2026-12-21 13:00:00+01
2463	3	2	4	15	2026-12-25 10:00:00+01	2026-12-25 11:00:00+01	picked_up		2026-12-22 10:20:00+01	2026-12-22 10:00:00+01
2465	12	6	4	15	2026-12-25 08:00:00+01	2026-12-25 10:00:00+01	picked_up		2026-12-22 08:20:00+01	2026-12-22 08:00:00+01
2467	14	7	1	15	2026-12-25 09:00:00+01	2026-12-25 11:00:00+01	picked_up		2026-12-22 09:20:00+01	2026-12-22 09:00:00+01
2468	4	8	1	14	2026-12-28 07:00:00+01	2026-12-28 12:00:00+01	in_progress		2026-12-24 12:00:00+01	2026-12-24 11:40:00+01
2472	10	9	1	14	2026-12-28 14:00:00+01	2026-12-28 17:00:00+01	planned		2026-12-25 14:20:00+01	2026-12-25 14:00:00+01
2474	2	1	2	15	2026-12-28 07:00:00+01	2026-12-28 08:00:00+01	ready		2026-12-24 17:42:00+01	2026-12-24 17:22:00+01
2476	5	6	4	15	2026-12-28 07:00:00+01	2026-12-28 09:00:00+01	ready		2026-12-24 18:57:00+01	2026-12-24 18:37:00+01
2477	11	10	2	15	2026-12-28 15:00:00+01	2026-12-28 18:00:00+01	planned		2026-12-25 15:20:00+01	2026-12-25 15:00:00+01
2479	6	5	3	15	2026-12-28 08:00:00+01	2026-12-28 09:00:00+01	ready		2026-12-25 08:20:00+01	2026-12-25 08:00:00+01
2481	1	4	2	14	2026-12-28 09:00:00+01	2026-12-28 11:00:00+01	waiting	Piszczenie przy hamowaniu, szczególnie na mokrej nawierzchni. Od wczoraj świeci się kontrolka ABS.	2026-12-26 14:20:00+01	2026-12-26 14:05:00+01
2483	8	3	2	15	2026-12-28 11:00:00+01	2026-12-28 13:00:00+01	planned		2026-12-25 11:20:00+01	2026-12-25 11:00:00+01
2485	7	2	4	14	2026-12-28 10:00:00+01	2026-12-28 11:00:00+01	in_progress		2026-12-25 10:20:00+01	2026-12-25 10:00:00+01
2486	9	5	3	15	2026-12-28 12:00:00+01	2026-12-28 13:00:00+01	planned		2026-12-25 08:47:00+01	2026-12-25 08:27:00+01
2488	3	11	1	15	2026-12-29 08:00:00+01	2026-12-29 09:00:00+01	planned		2026-12-25 12:11:00+01	2026-12-25 11:51:00+01
2490	12	1	2	15	2026-12-29 09:00:00+01	2026-12-29 10:00:00+01	planned		2026-12-25 13:53:00+01	2026-12-25 13:33:00+01
2493	15	5	3	15	2026-12-30 10:00:00+01	2026-12-30 11:00:00+01	planned		2026-12-27 10:20:00+01	2026-12-27 10:00:00+01
2461	14	1	2	15	2026-12-26 08:00:00+01	2026-12-26 09:00:00+01	picked_up		2026-12-23 08:20:00+01	2026-12-23 08:00:00+01
2462	15	6	4	15	2026-12-26 08:00:00+01	2026-12-26 10:00:00+01	picked_up		2026-12-23 08:20:00+01	2026-12-23 08:00:00+01
2464	11	5	3	15	2026-12-26 09:00:00+01	2026-12-26 10:00:00+01	picked_up		2026-12-23 09:20:00+01	2026-12-23 09:00:00+01
2466	7	2	4	15	2026-12-26 11:00:00+01	2026-12-26 12:00:00+01	picked_up		2026-12-23 11:20:00+01	2026-12-23 11:00:00+01
2494	13	6	4	15	2027-01-02 08:00:00+01	2027-01-02 10:00:00+01	planned		2026-12-27 12:20:00+01	2026-12-27 12:00:00+01
2495	3	3	2	15	2027-01-02 09:00:00+01	2027-01-02 11:00:00+01	planned		2026-12-27 12:20:00+01	2026-12-27 12:00:00+01
2496	5	5	3	15	2027-01-02 10:00:00+01	2027-01-02 11:00:00+01	planned		2026-12-27 12:20:00+01	2026-12-27 12:00:00+01
2497	10	4	1	15	2027-01-02 11:00:00+01	2027-01-02 13:00:00+01	planned		2026-12-27 12:20:00+01	2026-12-27 12:00:00+01
1880	2	14	2	15	2026-06-26 14:00:00+02	2026-06-26 16:00:00+02	picked_up		2026-06-23 14:20:00+02	2026-06-23 14:00:00+02
1440	2	1	2	15	2026-02-16 14:00:00+01	2026-02-16 15:00:00+01	picked_up		2026-02-13 14:20:00+01	2026-02-13 14:00:00+01
2140	2	9	2	15	2026-09-14 14:00:00+02	2026-09-14 17:00:00+02	picked_up		2026-09-11 14:20:00+02	2026-09-11 14:00:00+02
1460	3	3	1	15	2026-02-20 14:00:00+01	2026-02-20 16:00:00+01	picked_up		2026-02-17 14:20:00+01	2026-02-17 14:00:00+01
2160	3	10	1	15	2026-09-21 14:00:00+02	2026-09-21 17:00:00+02	picked_up		2026-09-18 14:20:00+02	2026-09-18 14:00:00+02
1720	3	14	1	15	2026-05-08 14:00:00+02	2026-05-08 16:00:00+02	picked_up		2026-05-05 14:20:00+02	2026-05-05 14:00:00+02
1480	4	4	2	15	2026-02-26 14:00:00+01	2026-02-26 16:00:00+01	picked_up		2026-02-23 14:20:00+01	2026-02-23 14:00:00+01
2180	4	11	2	15	2026-09-28 14:00:00+02	2026-09-28 15:00:00+02	picked_up		2026-09-25 14:20:00+02	2026-09-25 14:00:00+02
1740	4	5	3	15	2026-05-14 14:00:00+02	2026-05-14 15:00:00+02	picked_up		2026-05-11 14:20:00+02	2026-05-11 14:00:00+02
1760	5	1	1	15	2026-05-20 14:00:00+02	2026-05-20 15:00:00+02	picked_up		2026-05-17 14:20:00+02	2026-05-17 14:00:00+02
1320	5	4	1	15	2026-01-08 14:00:00+01	2026-01-08 16:00:00+01	picked_up		2026-01-05 14:20:00+01	2026-01-05 14:00:00+01
2020	5	11	1	15	2026-08-10 14:00:00+02	2026-08-10 15:00:00+02	picked_up		2026-08-07 14:20:00+02	2026-08-07 14:00:00+02
1780	6	3	2	15	2026-05-26 14:00:00+02	2026-05-26 16:00:00+02	picked_up		2026-05-23 14:20:00+02	2026-05-23 14:00:00+02
1340	6	9	2	15	2026-01-14 14:00:00+01	2026-01-14 17:00:00+01	picked_up		2026-01-11 14:20:00+01	2026-01-11 14:00:00+01
2040	6	14	2	15	2026-08-14 14:00:00+02	2026-08-14 16:00:00+02	picked_up		2026-08-11 14:20:00+02	2026-08-11 14:00:00+02
1360	7	10	1	15	2026-01-20 14:00:00+01	2026-01-20 17:00:00+01	picked_up		2026-01-17 14:20:00+01	2026-01-17 14:00:00+01
2060	7	5	3	15	2026-08-20 14:00:00+02	2026-08-20 15:00:00+02	picked_up		2026-08-17 14:20:00+02	2026-08-17 14:00:00+02
1620	7	3	1	15	2026-04-08 14:00:00+02	2026-04-08 16:00:00+02	picked_up		2026-04-05 14:20:00+02	2026-04-05 14:00:00+02
2320	7	10	1	15	2026-11-09 14:00:00+01	2026-11-09 17:00:00+01	picked_up		2026-11-06 14:20:00+01	2026-11-06 14:00:00+01
1380	8	11	2	15	2026-01-26 14:00:00+01	2026-01-26 15:00:00+01	picked_up		2026-01-23 14:20:00+01	2026-01-23 14:00:00+01
2080	8	1	2	15	2026-08-26 14:00:00+02	2026-08-26 15:00:00+02	picked_up		2026-08-23 14:20:00+02	2026-08-23 14:00:00+02
1640	8	4	2	15	2026-04-14 14:00:00+02	2026-04-14 16:00:00+02	picked_up		2026-04-11 14:20:00+02	2026-04-11 14:00:00+02
2340	8	11	2	15	2026-11-16 14:00:00+01	2026-11-16 15:00:00+01	picked_up		2026-11-13 14:20:00+01	2026-11-13 14:00:00+01
1660	9	9	1	15	2026-04-20 14:00:00+02	2026-04-20 17:00:00+02	picked_up		2026-04-17 14:20:00+02	2026-04-17 14:00:00+02
2360	9	14	1	15	2026-11-20 14:00:00+01	2026-11-20 16:00:00+01	picked_up		2026-11-17 14:20:00+01	2026-11-17 14:00:00+01
1220	9	11	1	15	2025-12-08 14:00:00+01	2025-12-08 15:00:00+01	picked_up		2025-12-05 14:20:00+01	2025-12-05 14:00:00+01
1920	9	1	1	15	2026-07-08 14:00:00+02	2026-07-08 15:00:00+02	picked_up		2026-07-05 14:20:00+02	2026-07-05 14:00:00+02
1680	10	10	2	15	2026-04-27 14:00:00+02	2026-04-27 17:00:00+02	picked_up		2026-04-24 14:20:00+02	2026-04-24 14:00:00+02
2380	10	5	3	15	2026-11-26 14:00:00+01	2026-11-26 15:00:00+01	picked_up		2026-11-23 14:20:00+01	2026-11-23 14:00:00+01
1240	10	14	2	15	2025-12-15 14:00:00+01	2025-12-15 16:00:00+01	picked_up		2025-12-12 14:20:00+01	2025-12-12 14:00:00+01
1940	10	3	2	15	2026-07-14 14:00:00+02	2026-07-14 16:00:00+02	picked_up		2026-07-11 14:20:00+02	2026-07-11 14:00:00+02
1260	11	5	3	15	2025-12-22 14:00:00+01	2025-12-22 15:00:00+01	picked_up		2025-12-19 14:20:00+01	2025-12-19 14:00:00+01
1960	11	4	1	15	2026-07-20 14:00:00+02	2026-07-20 16:00:00+02	picked_up		2026-07-17 14:20:00+02	2026-07-17 14:00:00+02
1520	11	10	1	15	2026-03-09 14:00:00+01	2026-03-09 17:00:00+01	picked_up		2026-03-06 14:20:00+01	2026-03-06 14:00:00+01
2220	11	5	3	15	2026-10-08 14:00:00+02	2026-10-08 15:00:00+02	picked_up		2026-10-05 14:20:00+02	2026-10-05 14:00:00+02
1280	12	1	2	15	2025-12-26 14:00:00+01	2025-12-26 15:00:00+01	picked_up		2025-12-23 14:20:00+01	2025-12-23 14:00:00+01
1980	12	9	2	15	2026-07-27 14:00:00+02	2026-07-27 17:00:00+02	picked_up		2026-07-24 14:20:00+02	2026-07-24 14:00:00+02
1540	12	11	2	15	2026-03-16 14:00:00+01	2026-03-16 15:00:00+01	picked_up		2026-03-13 14:20:00+01	2026-03-13 14:00:00+01
2240	12	1	2	15	2026-10-14 14:00:00+02	2026-10-14 15:00:00+02	picked_up		2026-10-11 14:20:00+02	2026-10-11 14:00:00+02
1560	13	14	1	15	2026-03-20 14:00:00+01	2026-03-20 16:00:00+01	picked_up		2026-03-17 14:20:00+01	2026-03-17 14:00:00+01
2260	13	3	1	15	2026-10-20 14:00:00+02	2026-10-20 16:00:00+02	picked_up		2026-10-17 14:20:00+02	2026-10-17 14:00:00+02
1820	13	9	1	15	2026-06-08 14:00:00+02	2026-06-08 17:00:00+02	picked_up		2026-06-05 14:20:00+02	2026-06-05 14:00:00+02
1580	14	5	3	15	2026-03-26 14:00:00+01	2026-03-26 15:00:00+01	picked_up		2026-03-23 14:20:00+01	2026-03-23 14:00:00+01
2280	14	4	2	15	2026-10-26 14:00:00+01	2026-10-26 16:00:00+01	picked_up		2026-10-23 14:20:00+02	2026-10-23 14:00:00+02
1840	14	10	2	15	2026-06-15 14:00:00+02	2026-06-15 17:00:00+02	picked_up		2026-06-12 14:20:00+02	2026-06-12 14:00:00+02
1860	15	11	1	15	2026-06-22 14:00:00+02	2026-06-22 15:00:00+02	picked_up		2026-06-19 14:20:00+02	2026-06-19 14:00:00+02
1420	15	5	3	15	2026-02-09 14:00:00+01	2026-02-09 15:00:00+01	picked_up		2026-02-06 14:20:00+01	2026-02-06 14:00:00+01
2120	15	4	1	15	2026-09-08 14:00:00+02	2026-09-08 16:00:00+02	picked_up		2026-09-05 14:20:00+02	2026-09-05 14:00:00+02
2210	9	12	1	\N	2026-10-12 10:00:00+02	2026-10-12 11:00:00+02	cancelled		2026-10-09 10:20:00+02	2026-10-09 10:00:00+02
2010	9	12	1	\N	2026-08-11 10:00:00+02	2026-08-11 11:00:00+02	cancelled		2026-08-08 10:20:00+02	2026-08-08 10:00:00+02
1810	9	12	1	\N	2026-06-11 10:00:00+02	2026-06-11 11:00:00+02	cancelled		2026-06-08 10:20:00+02	2026-06-08 10:00:00+02
1610	9	12	1	\N	2026-04-13 10:00:00+02	2026-04-13 11:00:00+02	cancelled		2026-04-10 10:20:00+02	2026-04-10 10:00:00+02
1410	9	12	1	\N	2026-02-11 10:00:00+01	2026-02-11 11:00:00+01	cancelled		2026-02-08 10:20:00+01	2026-02-08 10:00:00+01
1210	9	12	1	\N	2025-12-11 10:00:00+01	2025-12-11 11:00:00+01	cancelled		2025-12-08 10:20:00+01	2025-12-08 10:00:00+01
\.


--
-- Data for Name: services; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.services (id, name, short_name, description, station_type, base_price, duration_minutes, is_featured) FROM stdin;
1	Wymiana oleju i filtrów	Olej	Olej silnikowy z filtrem oleju, powietrza i kabinowym. Stary olej oddajemy do utylizacji.	lift	28900	60	t
2	Diagnostyka komputerowa	Diagnostyka	Odczyt błędów sterowników i sprawdzenie kontrolek. Wynik dostajesz e-mailem.	tyres	14900	60	t
3	Serwis klimatyzacji	Klimatyzacja	Odgrzybianie, kontrola szczelności i uzupełnienie czynnika.	lift	21900	120	t
4	Hamulce: klocki przód	Hamulce	Wymiana klocków z kontrolą tarcz i płynu. Jeśli tarcze są poniżej minimum, zapytamy o zgodę przed wymianą.	lift	32000	90	t
5	Geometria kół	Geometria	Pomiar i ustawienie zbieżności na stanowisku 3.	alignment	18000	60	t
6	Wymiana opon	Opony	Wymiana i wyważenie czterech kół razem z kontrolą ciśnienia.	tyres	16000	120	f
7	Hamulce: klocki i tarcze	Hamulce	Wymiana klocków i tarcz na jednej osi z odpowietrzeniem układu.	lift	67000	120	f
8	Rozrząd	Rozrząd	Wymiana paska lub łańcucha rozrządu razem z pompą wody.	lift	145000	300	f
9	Sprzęgło	Sprzęgło	Wymiana tarczy, docisku i łożyska sprzęgła.	lift	134000	180	f
10	Amortyzatory	Amortyzatory	Wymiana pary amortyzatorów na jednej osi z kontrolą zawieszenia.	lift	100000	180	f
11	Czujnik ABS	ABS	Wymiana czujnika prędkości koła i skasowanie błędu w sterowniku.	lift	34000	60	f
12	Wymiana płynu hamulcowego	Płyn hamulcowy	Wymiana płynu i odpowietrzenie całego układu hamulcowego.	lift	15000	60	f
13	Wymiana akumulatora	Akumulator	Pomiar ładowania, wymiana akumulatora i utylizacja starego.	tyres	12000	60	f
14	Naprawa układu wydechowego	Wydech	Wymiana uszkodzonego odcinka wydechu i sprawdzenie szczelności.	lift	45000	120	f
\.


--
-- Data for Name: stations; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.stations (id, number, type) FROM stdin;
1	1	lift
2	2	lift
3	3	alignment
4	4	tyres
\.


--
-- Data for Name: users; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.users (id, name, email, phone, password_hash, role, created_at, is_blocked, auth_version) FROM stdin;
1	Anna Kowalska	anna.kowalska@example.com	600 112 934	\N	client	2025-08-15 00:00:00+02	f	0
2	Piotr Zieliński	piotr.zielinski@example.com	600 114 209	\N	client	2025-08-15 00:00:00+02	f	0
3	Katarzyna Wójcik	katarzyna.wojcik@example.com	600 116 478	\N	client	2025-08-15 00:00:00+02	f	0
4	Tomasz Lewandowski	tomasz.lewandowski@example.com	600 120 547	\N	client	2025-08-15 00:00:00+02	f	0
5	Magdalena Kamińska	magdalena.kaminska@example.com	600 127 655	\N	client	2025-08-15 00:00:00+02	f	0
6	Jakub Szymański	jakub.szymanski@example.com	600 131 872	\N	client	2025-08-15 00:00:00+02	f	0
7	Ewa Dąbrowska	ewa.dabrowska@example.com	600 118 402	\N	client	2025-08-15 00:00:00+02	f	0
8	Michał Kozłowski	michal.kozlowski@example.com	600 139 218	\N	client	2025-08-15 00:00:00+02	f	0
9	Joanna Jankowska	joanna.jankowska@example.com	600 145 730	\N	client	2025-08-15 00:00:00+02	f	0
10	Krzysztof Mazur	krzysztof.mazur@example.com	600 148 361	\N	client	2025-08-15 00:00:00+02	f	0
11	Piekarnia Rogalik	flota@piekarnia-rogalik.example.com	600 150 904	\N	client	2025-08-15 00:00:00+02	f	0
12	Barbara Krawczyk	barbara.krawczyk@example.com	600 151 086	\N	client	2025-08-15 00:00:00+02	f	0
13	Natalia Wrona	natalia.wrona@example.com	600 156 293	\N	client	2025-08-15 00:00:00+02	f	0
14	Marek Nowak	marek.nowak@example.com	600 160 118	\N	mechanic	2025-08-15 00:00:00+02	f	0
15	Piotr Wiśniewski	piotr.wisniewski@example.com	600 160 225	\N	mechanic	2025-08-15 00:00:00+02	f	0
16	Eva Adamczyk	eva.adamczyk@example.com	600 160 300	\N	admin	2025-08-15 00:00:00+02	f	0
\.


--
-- Name: cars_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.cars_id_seq', 15, true);


--
-- Name: estimate_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.estimate_items_id_seq', 88, true);


--
-- Name: order_photos_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.order_photos_id_seq', 2, true);


--
-- Name: order_status_history_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.order_status_history_id_seq', 289, true);


--
-- Name: orders_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.orders_id_seq', 2500, false);


--
-- Name: services_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.services_id_seq', 14, true);


--
-- Name: stations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.stations_id_seq', 5, false);


--
-- Name: users_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.users_id_seq', 17, false);


--
-- Name: cars cars_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cars
    ADD CONSTRAINT cars_pkey PRIMARY KEY (id);


--
-- Name: cars cars_plate_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cars
    ADD CONSTRAINT cars_plate_unique UNIQUE (plate);


--
-- Name: estimate_items estimate_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.estimate_items
    ADD CONSTRAINT estimate_items_pkey PRIMARY KEY (id);


--
-- Name: estimate_items estimate_items_position_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.estimate_items
    ADD CONSTRAINT estimate_items_position_unique UNIQUE (order_id, "position");


--
-- Name: estimates estimates_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.estimates
    ADD CONSTRAINT estimates_pkey PRIMARY KEY (order_id);


--
-- Name: opening_hours opening_hours_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.opening_hours
    ADD CONSTRAINT opening_hours_pkey PRIMARY KEY (weekday);


--
-- Name: order_photos order_photos_path_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_photos
    ADD CONSTRAINT order_photos_path_unique UNIQUE (path);


--
-- Name: order_photos order_photos_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_photos
    ADD CONSTRAINT order_photos_pkey PRIMARY KEY (id);


--
-- Name: order_status_history order_status_history_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_status_history
    ADD CONSTRAINT order_status_history_pkey PRIMARY KEY (id);


--
-- Name: orders orders_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.orders
    ADD CONSTRAINT orders_pkey PRIMARY KEY (id);


--
-- Name: orders orders_station_overlap; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.orders
    ADD CONSTRAINT orders_station_overlap EXCLUDE USING gist (station_id WITH =, tstzrange(starts_at, ends_at) WITH &&) WHERE (((status)::text <> 'cancelled'::text));


--
-- Name: services services_name_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.services
    ADD CONSTRAINT services_name_unique UNIQUE (name);


--
-- Name: services services_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.services
    ADD CONSTRAINT services_pkey PRIMARY KEY (id);


--
-- Name: stations stations_number_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stations
    ADD CONSTRAINT stations_number_unique UNIQUE (number);


--
-- Name: stations stations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stations
    ADD CONSTRAINT stations_pkey PRIMARY KEY (id);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: cars_owner_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cars_owner_idx ON public.cars USING btree (owner_id);


--
-- Name: order_status_history_order_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX order_status_history_order_idx ON public.order_status_history USING btree (order_id);


--
-- Name: orders_car_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX orders_car_idx ON public.orders USING btree (car_id);


--
-- Name: orders_starts_at_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX orders_starts_at_idx ON public.orders USING btree (starts_at);


--
-- Name: users_email_unique; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX users_email_unique ON public.users USING btree (lower((email)::text));


--
-- Name: v_estimate_totals _RETURN; Type: RULE; Schema: public; Owner: -
--

CREATE OR REPLACE VIEW public.v_estimate_totals AS
 SELECT estimates.order_id,
    COALESCE(sum(items.amount) FILTER (WHERE ((items.decision)::text = 'agreed'::text)), (0)::bigint) AS total,
    COALESCE(sum(items.amount) FILTER (WHERE ((items.decision)::text = 'pending'::text)), (0)::bigint) AS pending,
    COALESCE(sum(items.amount) FILTER (WHERE ((items.decision)::text = 'declined'::text)), (0)::bigint) AS declined,
        CASE
            WHEN (estimates.sent_at IS NULL) THEN 'draft'::text
            WHEN (count(*) FILTER (WHERE ((items.decision)::text = 'pending'::text)) > 0) THEN 'waiting'::text
            WHEN (count(*) FILTER (WHERE ((items.decision)::text = 'declined'::text)) > 0) THEN 'declined'::text
            ELSE 'accepted'::text
        END AS state
   FROM (public.estimates
     LEFT JOIN public.estimate_items items ON ((items.order_id = estimates.order_id)))
  GROUP BY estimates.order_id;


--
-- Name: orders orders_status_history; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER orders_status_history AFTER INSERT OR UPDATE OF status ON public.orders FOR EACH ROW EXECUTE FUNCTION public.record_order_status();


--
-- Name: cars cars_owner_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cars
    ADD CONSTRAINT cars_owner_fk FOREIGN KEY (owner_id) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: estimate_items estimate_items_estimate_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.estimate_items
    ADD CONSTRAINT estimate_items_estimate_fk FOREIGN KEY (order_id) REFERENCES public.estimates(order_id) ON DELETE CASCADE;


--
-- Name: estimates estimates_order_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.estimates
    ADD CONSTRAINT estimates_order_fk FOREIGN KEY (order_id) REFERENCES public.orders(id) ON DELETE CASCADE;


--
-- Name: order_photos order_photos_order_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_photos
    ADD CONSTRAINT order_photos_order_fk FOREIGN KEY (order_id) REFERENCES public.orders(id) ON DELETE CASCADE;


--
-- Name: order_photos order_photos_uploaded_by_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_photos
    ADD CONSTRAINT order_photos_uploaded_by_fk FOREIGN KEY (uploaded_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: order_status_history order_status_history_order_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_status_history
    ADD CONSTRAINT order_status_history_order_fk FOREIGN KEY (order_id) REFERENCES public.orders(id) ON DELETE CASCADE;


--
-- Name: orders orders_car_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.orders
    ADD CONSTRAINT orders_car_fk FOREIGN KEY (car_id) REFERENCES public.cars(id) ON DELETE RESTRICT;


--
-- Name: orders orders_mechanic_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.orders
    ADD CONSTRAINT orders_mechanic_fk FOREIGN KEY (mechanic_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: orders orders_service_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.orders
    ADD CONSTRAINT orders_service_fk FOREIGN KEY (service_id) REFERENCES public.services(id) ON DELETE RESTRICT;


--
-- Name: orders orders_station_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.orders
    ADD CONSTRAINT orders_station_fk FOREIGN KEY (station_id) REFERENCES public.stations(id) ON DELETE RESTRICT;


--
-- PostgreSQL database dump complete
--

\unrestrict kC5Why9XaYc4gIeO8Z4giq0hOGdw8lSYqPGnZ1ubuFnQoXRWPhflWCR1DuF5q5m


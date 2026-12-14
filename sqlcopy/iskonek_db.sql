--
-- PostgreSQL database dump
--

\restrict StwV99kVCx6if77ZdU7UjJUWuWijMdzdC7870j90AeBsKK53Cv9EpXcJ7LIsSCa

-- Dumped from database version 18.6
-- Dumped by pg_dump version 18.6

-- Started on 2026-12-13 21:18:58

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- TOC entry 237 (class 1255 OID 19048)
-- Name: update_timestamp_column(); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.update_timestamp_column() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$;


ALTER FUNCTION public.update_timestamp_column() OWNER TO postgres;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- TOC entry 234 (class 1259 OID 19224)
-- Name: admin_activity_logs; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.admin_activity_logs (
    log_id integer NOT NULL,
    admin_id integer NOT NULL,
    activity character varying(255) NOT NULL,
    target_type character varying(50) NOT NULL,
    target_id integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


ALTER TABLE public.admin_activity_logs OWNER TO postgres;

--
-- TOC entry 233 (class 1259 OID 19223)
-- Name: admin_activity_logs_log_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.admin_activity_logs_log_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.admin_activity_logs_log_id_seq OWNER TO postgres;

--
-- TOC entry 5135 (class 0 OID 0)
-- Dependencies: 233
-- Name: admin_activity_logs_log_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.admin_activity_logs_log_id_seq OWNED BY public.admin_activity_logs.log_id;


--
-- TOC entry 222 (class 1259 OID 19072)
-- Name: categories; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.categories (
    category_id integer NOT NULL,
    category_name character varying(100) NOT NULL,
    description text
);


ALTER TABLE public.categories OWNER TO postgres;

--
-- TOC entry 221 (class 1259 OID 19071)
-- Name: categories_category_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.categories_category_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.categories_category_id_seq OWNER TO postgres;

--
-- TOC entry 5138 (class 0 OID 0)
-- Dependencies: 221
-- Name: categories_category_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.categories_category_id_seq OWNED BY public.categories.category_id;


--
-- TOC entry 224 (class 1259 OID 19085)
-- Name: category_keywords; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.category_keywords (
    keyword_id integer NOT NULL,
    category_id integer NOT NULL,
    keyword character varying(100) NOT NULL
);


ALTER TABLE public.category_keywords OWNER TO postgres;

--
-- TOC entry 223 (class 1259 OID 19084)
-- Name: category_keywords_keyword_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.category_keywords_keyword_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.category_keywords_keyword_id_seq OWNER TO postgres;

--
-- TOC entry 5141 (class 0 OID 0)
-- Dependencies: 223
-- Name: category_keywords_keyword_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.category_keywords_keyword_id_seq OWNED BY public.category_keywords.keyword_id;


--
-- TOC entry 228 (class 1259 OID 19140)
-- Name: item_custody; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.item_custody (
    custody_id integer NOT NULL,
    report_id integer NOT NULL,
    received_by integer NOT NULL,
    received_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    is_currently_held boolean DEFAULT true NOT NULL,
    released_by integer,
    released_at timestamp without time zone,
    claimant_name character varying(150),
    claimant_student_id character varying(50),
    claimant_email character varying(254),
    release_remarks text,
    receipt_sent_at timestamp without time zone
);


ALTER TABLE public.item_custody OWNER TO postgres;

--
-- TOC entry 227 (class 1259 OID 19139)
-- Name: item_custody_custody_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.item_custody_custody_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.item_custody_custody_id_seq OWNER TO postgres;

--
-- TOC entry 5144 (class 0 OID 0)
-- Dependencies: 227
-- Name: item_custody_custody_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.item_custody_custody_id_seq OWNED BY public.item_custody.custody_id;


--
-- TOC entry 232 (class 1259 OID 19197)
-- Name: notifications; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.notifications (
    notification_id integer NOT NULL,
    user_id integer NOT NULL,
    report_id integer,
    message text NOT NULL,
    is_read boolean DEFAULT false NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


ALTER TABLE public.notifications OWNER TO postgres;

--
-- TOC entry 231 (class 1259 OID 19196)
-- Name: notifications_notification_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.notifications_notification_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.notifications_notification_id_seq OWNER TO postgres;

--
-- TOC entry 5147 (class 0 OID 0)
-- Dependencies: 231
-- Name: notifications_notification_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.notifications_notification_id_seq OWNED BY public.notifications.notification_id;


--
-- TOC entry 226 (class 1259 OID 19102)
-- Name: reports; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.reports (
    report_id integer NOT NULL,
    user_id integer NOT NULL,
    category_id integer NOT NULL,
    report_type character varying(20) NOT NULL,
    item_name character varying(150) NOT NULL,
    description text NOT NULL,
    date_occurred date NOT NULL,
    location character varying(200) NOT NULL,
    photo_path character varying(255),
    status character varying(30) DEFAULT 'Active'::character varying NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    brand character varying(100),
    item_color character varying(100),
    show_email boolean DEFAULT false NOT NULL,
    show_contact boolean DEFAULT false NOT NULL,
    CONSTRAINT reports_report_type_check CHECK (((report_type)::text = ANY ((ARRAY['Lost'::character varying, 'Found'::character varying])::text[])))
);


ALTER TABLE public.reports OWNER TO postgres;

--
-- TOC entry 225 (class 1259 OID 19101)
-- Name: reports_report_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.reports_report_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.reports_report_id_seq OWNER TO postgres;

--
-- TOC entry 5150 (class 0 OID 0)
-- Dependencies: 225
-- Name: reports_report_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.reports_report_id_seq OWNED BY public.reports.report_id;


--
-- TOC entry 230 (class 1259 OID 19171)
-- Name: status_history; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.status_history (
    history_id integer NOT NULL,
    report_id integer NOT NULL,
    changed_by integer NOT NULL,
    old_status character varying(30),
    new_status character varying(30) NOT NULL,
    changed_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    remarks text
);


ALTER TABLE public.status_history OWNER TO postgres;

--
-- TOC entry 229 (class 1259 OID 19170)
-- Name: status_history_history_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.status_history_history_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.status_history_history_id_seq OWNER TO postgres;

--
-- TOC entry 5153 (class 0 OID 0)
-- Dependencies: 229
-- Name: status_history_history_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.status_history_history_id_seq OWNED BY public.status_history.history_id;


--
-- TOC entry 220 (class 1259 OID 19050)
-- Name: users; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.users (
    user_id integer NOT NULL,
    full_name character varying(150) NOT NULL,
    institutional_email character varying(255) NOT NULL,
    password_hash character varying(255) NOT NULL,
    role character varying(20) NOT NULL,
    account_status character varying(30) DEFAULT 'Pending'::character varying NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    student_number character varying(50),
    first_name character varying(100),
    last_name character varying(100),
    contact character varying(30),
    program character varying(100),
    section character varying(50),
    CONSTRAINT users_role_check CHECK (((role)::text = ANY ((ARRAY['Student'::character varying, 'Admin'::character varying])::text[])))
);


ALTER TABLE public.users OWNER TO postgres;

--
-- TOC entry 219 (class 1259 OID 19049)
-- Name: users_user_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.users_user_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.users_user_id_seq OWNER TO postgres;

--
-- TOC entry 5156 (class 0 OID 0)
-- Dependencies: 219
-- Name: users_user_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.users_user_id_seq OWNED BY public.users.user_id;


--
-- TOC entry 236 (class 1259 OID 19247)
-- Name: v_categories; Type: VIEW; Schema: public; Owner: postgres
--

CREATE VIEW public.v_categories AS
 SELECT category_id,
    category_name,
    description
   FROM public.categories;


ALTER VIEW public.v_categories OWNER TO postgres;

--
-- TOC entry 235 (class 1259 OID 19243)
-- Name: v_users; Type: VIEW; Schema: public; Owner: postgres
--

CREATE VIEW public.v_users AS
 SELECT user_id,
    full_name,
    institutional_email,
    role,
    account_status,
    created_at
   FROM public.users
  ORDER BY user_id DESC;


ALTER VIEW public.v_users OWNER TO postgres;

--
-- TOC entry 4917 (class 2604 OID 19227)
-- Name: admin_activity_logs log_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.admin_activity_logs ALTER COLUMN log_id SET DEFAULT nextval('public.admin_activity_logs_log_id_seq'::regclass);


--
-- TOC entry 4903 (class 2604 OID 19075)
-- Name: categories category_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.categories ALTER COLUMN category_id SET DEFAULT nextval('public.categories_category_id_seq'::regclass);


--
-- TOC entry 4904 (class 2604 OID 19088)
-- Name: category_keywords keyword_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.category_keywords ALTER COLUMN keyword_id SET DEFAULT nextval('public.category_keywords_keyword_id_seq'::regclass);


--
-- TOC entry 4909 (class 2604 OID 19143)
-- Name: item_custody custody_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.item_custody ALTER COLUMN custody_id SET DEFAULT nextval('public.item_custody_custody_id_seq'::regclass);


--
-- TOC entry 4914 (class 2604 OID 19200)
-- Name: notifications notification_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.notifications ALTER COLUMN notification_id SET DEFAULT nextval('public.notifications_notification_id_seq'::regclass);


--
-- TOC entry 4905 (class 2604 OID 19105)
-- Name: reports report_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.reports ALTER COLUMN report_id SET DEFAULT nextval('public.reports_report_id_seq'::regclass);


--
-- TOC entry 4912 (class 2604 OID 19174)
-- Name: status_history history_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.status_history ALTER COLUMN history_id SET DEFAULT nextval('public.status_history_history_id_seq'::regclass);


--
-- TOC entry 4900 (class 2604 OID 19053)
-- Name: users user_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.users ALTER COLUMN user_id SET DEFAULT nextval('public.users_user_id_seq'::regclass);


--
-- TOC entry 5127 (class 0 OID 19224)
-- Dependencies: 234
-- Data for Name: admin_activity_logs; Type: TABLE DATA; Schema: public; Owner: postgres
--

INSERT INTO public.admin_activity_logs VALUES (5, 2, 'Updated report', 'report', 5, '2026-12-13 21:08:19.914745');


--
-- TOC entry 5115 (class 0 OID 19072)
-- Dependencies: 222
-- Data for Name: categories; Type: TABLE DATA; Schema: public; Owner: postgres
--

INSERT INTO public.categories VALUES (1, 'Electronics & Gadgets', 'Phones, laptops, chargers, earphones, and USB drives');
INSERT INTO public.categories VALUES (2, 'IDs & Cards', 'Student IDs, ATM cards, and beep cards');
INSERT INTO public.categories VALUES (3, 'Bags & Wallets', 'Backpacks, pouches, coin purses, and wallets');
INSERT INTO public.categories VALUES (4, 'Personal Items', 'Tumblers, umbrellas, keys, and eyeglasses');
INSERT INTO public.categories VALUES (5, 'Documents & Books', 'Notebooks, textbooks, folders, and printed papers');


--
-- TOC entry 5117 (class 0 OID 19085)
-- Dependencies: 224
-- Data for Name: category_keywords; Type: TABLE DATA; Schema: public; Owner: postgres
--

INSERT INTO public.category_keywords VALUES (1, 1, 'flash drive');
INSERT INTO public.category_keywords VALUES (2, 1, 'laptop');
INSERT INTO public.category_keywords VALUES (3, 1, 'earphones');
INSERT INTO public.category_keywords VALUES (4, 1, 'charger');
INSERT INTO public.category_keywords VALUES (5, 1, 'iphone');
INSERT INTO public.category_keywords VALUES (6, 1, 'phone');
INSERT INTO public.category_keywords VALUES (7, 2, 'card');
INSERT INTO public.category_keywords VALUES (8, 2, 'atm');
INSERT INTO public.category_keywords VALUES (9, 2, 'student id');
INSERT INTO public.category_keywords VALUES (10, 2, 'id');
INSERT INTO public.category_keywords VALUES (11, 3, 'pouch');
INSERT INTO public.category_keywords VALUES (12, 3, 'backpack');
INSERT INTO public.category_keywords VALUES (13, 3, 'bag');
INSERT INTO public.category_keywords VALUES (14, 3, 'wallet');
INSERT INTO public.category_keywords VALUES (15, 4, 'glasses');
INSERT INTO public.category_keywords VALUES (16, 4, 'keys');
INSERT INTO public.category_keywords VALUES (17, 4, 'umbrella');
INSERT INTO public.category_keywords VALUES (18, 4, 'aquaflask');
INSERT INTO public.category_keywords VALUES (19, 4, 'tumbler');
INSERT INTO public.category_keywords VALUES (20, 5, 'module');
INSERT INTO public.category_keywords VALUES (21, 5, 'folder');
INSERT INTO public.category_keywords VALUES (22, 5, 'book');
INSERT INTO public.category_keywords VALUES (23, 5, 'notebook');


--
-- TOC entry 5121 (class 0 OID 19140)
-- Dependencies: 228
-- Data for Name: item_custody; Type: TABLE DATA; Schema: public; Owner: postgres
--



--
-- TOC entry 5125 (class 0 OID 19197)
-- Dependencies: 232
-- Data for Name: notifications; Type: TABLE DATA; Schema: public; Owner: postgres
--



--
-- TOC entry 5119 (class 0 OID 19102)
-- Dependencies: 226
-- Data for Name: reports; Type: TABLE DATA; Schema: public; Owner: postgres
--

INSERT INTO public.reports (report_id, user_id, category_id, report_type, item_name, description, date_occurred, location, photo_path, status, created_at, updated_at) VALUES (1, 2, 3, 'Lost', 'Black wallet', 'MARAMING LAMAN YAN PAKIBALIK', '2026-12-01', 'NB 304', 'uploads/item_6b1e80d6417dd.jpg', 'Active', '2026-12-13 19:26:14.272995', '2026-12-13 19:26:14.272995');
INSERT INTO public.reports (report_id, user_id, category_id, report_type, item_name, description, date_occurred, location, photo_path, status, created_at, updated_at) VALUES (3, 2, 3, 'Lost', 'Black wallet', 'PLZZ PAKIBALIK', '2026-12-13', 'NB 304', 'uploads/item_6b1e91d42ebf9.jpg', 'Active', '2026-12-13 20:38:44.195371', '2026-12-13 20:38:44.195371');
INSERT INTO public.reports (report_id, user_id, category_id, report_type, item_name, description, date_occurred, location, photo_path, status, created_at, updated_at) VALUES (5, 2, 3, 'Lost', 'test', 'AKO YUNG ADMIN -ADMIN', '2020-03-11', 'test', 'bakit iamge url', 'Active', '2026-12-13 20:48:19.523544', '2026-12-13 21:08:19.913092');


--
-- TOC entry 5123 (class 0 OID 19171)
-- Dependencies: 230
-- Data for Name: status_history; Type: TABLE DATA; Schema: public; Owner: postgres
--



--
-- TOC entry 5113 (class 0 OID 19050)
-- Dependencies: 220
-- Data for Name: users; Type: TABLE DATA; Schema: public; Owner: postgres
--

INSERT INTO public.users (user_id, full_name, institutional_email, password_hash, role, account_status, created_at) VALUES (1, 'FaMO Administrator', 'famo.admin@pup.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'Active', '2026-12-13 17:34:36.337096');
INSERT INTO public.users (user_id, full_name, institutional_email, password_hash, role, account_status, created_at) VALUES (3, 'TEST TEST', 'limutosgerald@gmail.com', '$2y$10$oZ78MRBW4GwcP4463e3.JO5lOBgAC2KH5hv.I3FUJuw7Ob2z7yfRu', 'Student', 'Active', '2026-12-13 18:18:20.126547');
INSERT INTO public.users (user_id, full_name, institutional_email, password_hash, role, account_status, created_at) VALUES (2, 'Gerald Limutos', 'geraldplimutos@iskolarngbayan.pup.edu.ph', '$2y$10$Tjwy4uKHG35G5ICTefF1Eudz7SrnOSRrwMcm4g9IrzRN5nzef6nna', 'Student', 'Active', '2026-12-13 17:58:37.517354');


--
-- TOC entry 5158 (class 0 OID 0)
-- Dependencies: 233
-- Name: admin_activity_logs_log_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.admin_activity_logs_log_id_seq', 5, true);


--
-- TOC entry 5159 (class 0 OID 0)
-- Dependencies: 221
-- Name: categories_category_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.categories_category_id_seq', 5, true);


--
-- TOC entry 5160 (class 0 OID 0)
-- Dependencies: 223
-- Name: category_keywords_keyword_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.category_keywords_keyword_id_seq', 23, true);


--
-- TOC entry 5161 (class 0 OID 0)
-- Dependencies: 227
-- Name: item_custody_custody_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.item_custody_custody_id_seq', 2, true);


--
-- TOC entry 5162 (class 0 OID 0)
-- Dependencies: 231
-- Name: notifications_notification_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.notifications_notification_id_seq', 6, true);


--
-- TOC entry 5163 (class 0 OID 0)
-- Dependencies: 225
-- Name: reports_report_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.reports_report_id_seq', 5, true);


--
-- TOC entry 5164 (class 0 OID 0)
-- Dependencies: 229
-- Name: status_history_history_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.status_history_history_id_seq', 5, true);


--
-- TOC entry 5165 (class 0 OID 0)
-- Dependencies: 219
-- Name: users_user_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.users_user_id_seq', 3, true);


--
-- TOC entry 4950 (class 2606 OID 19236)
-- Name: admin_activity_logs admin_activity_logs_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.admin_activity_logs
    ADD CONSTRAINT admin_activity_logs_pkey PRIMARY KEY (log_id);


--
-- TOC entry 4927 (class 2606 OID 19083)
-- Name: categories categories_category_name_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.categories
    ADD CONSTRAINT categories_category_name_key UNIQUE (category_name);


--
-- TOC entry 4929 (class 2606 OID 19081)
-- Name: categories categories_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.categories
    ADD CONSTRAINT categories_pkey PRIMARY KEY (category_id);


--
-- TOC entry 4931 (class 2606 OID 19095)
-- Name: category_keywords category_keywords_category_id_keyword_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.category_keywords
    ADD CONSTRAINT category_keywords_category_id_keyword_key UNIQUE (category_id, keyword);


--
-- TOC entry 4933 (class 2606 OID 19093)
-- Name: category_keywords category_keywords_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.category_keywords
    ADD CONSTRAINT category_keywords_pkey PRIMARY KEY (keyword_id);


--
-- TOC entry 4940 (class 2606 OID 19152)
-- Name: item_custody item_custody_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.item_custody
    ADD CONSTRAINT item_custody_pkey PRIMARY KEY (custody_id);


--
-- TOC entry 4948 (class 2606 OID 19211)
-- Name: notifications notifications_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.notifications
    ADD CONSTRAINT notifications_pkey PRIMARY KEY (notification_id);


--
-- TOC entry 4938 (class 2606 OID 19124)
-- Name: reports reports_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.reports
    ADD CONSTRAINT reports_pkey PRIMARY KEY (report_id);


--
-- TOC entry 4945 (class 2606 OID 19184)
-- Name: status_history status_history_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.status_history
    ADD CONSTRAINT status_history_pkey PRIMARY KEY (history_id);


--
-- TOC entry 4923 (class 2606 OID 19069)
-- Name: users users_institutional_email_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_institutional_email_key UNIQUE (institutional_email);


--
-- TOC entry 4925 (class 2606 OID 19067)
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (user_id);


--
-- TOC entry 4946 (class 1259 OID 19222)
-- Name: idx_notifications_user_read; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_notifications_user_read ON public.notifications USING btree (user_id, is_read);


--
-- TOC entry 4934 (class 1259 OID 19137)
-- Name: idx_reports_category_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_reports_category_id ON public.reports USING btree (category_id);


--
-- TOC entry 4935 (class 1259 OID 19138)
-- Name: idx_reports_status_type; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_reports_status_type ON public.reports USING btree (status, report_type);


--
-- TOC entry 4936 (class 1259 OID 19136)
-- Name: idx_reports_user_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_reports_user_id ON public.reports USING btree (user_id);

--
-- TOC entry 4943 (class 1259 OID 19195)
-- Name: idx_status_history_report_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_status_history_report_id ON public.status_history USING btree (report_id);


--
-- TOC entry 4921 (class 1259 OID 19070)
-- Name: idx_users_email_lower; Type: INDEX; Schema: public; Owner: postgres
--

CREATE UNIQUE INDEX idx_users_email_lower ON public.users USING btree (lower((institutional_email)::text));

CREATE UNIQUE INDEX item_custody_one_current_record ON public.item_custody USING btree (report_id) WHERE is_currently_held = true;
CREATE UNIQUE INDEX users_student_number_unique ON public.users USING btree (upper((student_number)::text)) WHERE student_number IS NOT NULL AND student_number::text <> ''::text;
CREATE INDEX idx_reports_user_created ON public.reports USING btree (user_id, created_at DESC);
CREATE INDEX idx_reports_status_created ON public.reports USING btree (status, created_at DESC);
CREATE INDEX idx_notifications_user_read_created ON public.notifications USING btree (user_id, is_read, created_at DESC);


--
-- TOC entry 4962 (class 2620 OID 19135)
-- Name: reports trg_reports_updated_at; Type: TRIGGER; Schema: public; Owner: postgres
--

CREATE TRIGGER trg_reports_updated_at BEFORE UPDATE ON public.reports FOR EACH ROW EXECUTE FUNCTION public.update_timestamp_column();


--
-- TOC entry 4961 (class 2606 OID 19237)
-- Name: admin_activity_logs admin_activity_logs_admin_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.admin_activity_logs
    ADD CONSTRAINT admin_activity_logs_admin_id_fkey FOREIGN KEY (admin_id) REFERENCES public.users(user_id) ON DELETE RESTRICT;


--
-- TOC entry 4951 (class 2606 OID 19096)
-- Name: category_keywords category_keywords_category_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.category_keywords
    ADD CONSTRAINT category_keywords_category_id_fkey FOREIGN KEY (category_id) REFERENCES public.categories(category_id) ON DELETE CASCADE;


--
-- TOC entry 4954 (class 2606 OID 19160)
-- Name: item_custody item_custody_received_by_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.item_custody
    ADD CONSTRAINT item_custody_received_by_fkey FOREIGN KEY (received_by) REFERENCES public.users(user_id) ON DELETE RESTRICT;


--
-- TOC entry 4955 (class 2606 OID 19165)
-- Name: item_custody item_custody_released_by_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.item_custody
    ADD CONSTRAINT item_custody_released_by_fkey FOREIGN KEY (released_by) REFERENCES public.users(user_id) ON DELETE RESTRICT;

--
-- TOC entry 4956 (class 2606 OID 19155)
-- Name: item_custody item_custody_report_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.item_custody
    ADD CONSTRAINT item_custody_report_id_fkey FOREIGN KEY (report_id) REFERENCES public.reports(report_id) ON DELETE CASCADE;


--
-- TOC entry 4959 (class 2606 OID 19217)
-- Name: notifications notifications_report_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.notifications
    ADD CONSTRAINT notifications_report_id_fkey FOREIGN KEY (report_id) REFERENCES public.reports(report_id) ON DELETE SET NULL;


--
-- TOC entry 4960 (class 2606 OID 19212)
-- Name: notifications notifications_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.notifications
    ADD CONSTRAINT notifications_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(user_id) ON DELETE CASCADE;


--
-- TOC entry 4952 (class 2606 OID 19130)
-- Name: reports reports_category_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.reports
    ADD CONSTRAINT reports_category_id_fkey FOREIGN KEY (category_id) REFERENCES public.categories(category_id) ON DELETE RESTRICT;


--
-- TOC entry 4953 (class 2606 OID 19125)
-- Name: reports reports_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.reports
    ADD CONSTRAINT reports_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(user_id) ON DELETE CASCADE;


--
-- TOC entry 4957 (class 2606 OID 19190)
-- Name: status_history status_history_changed_by_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.status_history
    ADD CONSTRAINT status_history_changed_by_fkey FOREIGN KEY (changed_by) REFERENCES public.users(user_id) ON DELETE RESTRICT;


--
-- TOC entry 4958 (class 2606 OID 19185)
-- Name: status_history status_history_report_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.status_history
    ADD CONSTRAINT status_history_report_id_fkey FOREIGN KEY (report_id) REFERENCES public.reports(report_id) ON DELETE CASCADE;


--
-- TOC entry 5133 (class 0 OID 0)
-- Dependencies: 5
-- Name: SCHEMA public; Type: ACL; Schema: -; Owner: pg_database_owner
--

GRANT USAGE ON SCHEMA public TO iskonek_user;


--
-- TOC entry 5134 (class 0 OID 0)
-- Dependencies: 234
-- Name: TABLE admin_activity_logs; Type: ACL; Schema: public; Owner: postgres
--

GRANT SELECT,INSERT,DELETE,UPDATE ON TABLE public.admin_activity_logs TO iskonek_user;


--
-- TOC entry 5136 (class 0 OID 0)
-- Dependencies: 233
-- Name: SEQUENCE admin_activity_logs_log_id_seq; Type: ACL; Schema: public; Owner: postgres
--

GRANT SELECT,USAGE ON SEQUENCE public.admin_activity_logs_log_id_seq TO iskonek_user;


--
-- TOC entry 5137 (class 0 OID 0)
-- Dependencies: 222
-- Name: TABLE categories; Type: ACL; Schema: public; Owner: postgres
--

GRANT SELECT,INSERT,DELETE,UPDATE ON TABLE public.categories TO iskonek_user;


--
-- TOC entry 5139 (class 0 OID 0)
-- Dependencies: 221
-- Name: SEQUENCE categories_category_id_seq; Type: ACL; Schema: public; Owner: postgres
--

GRANT SELECT,USAGE ON SEQUENCE public.categories_category_id_seq TO iskonek_user;


--
-- TOC entry 5140 (class 0 OID 0)
-- Dependencies: 224
-- Name: TABLE category_keywords; Type: ACL; Schema: public; Owner: postgres
--

GRANT SELECT,INSERT,DELETE,UPDATE ON TABLE public.category_keywords TO iskonek_user;


--
-- TOC entry 5142 (class 0 OID 0)
-- Dependencies: 223
-- Name: SEQUENCE category_keywords_keyword_id_seq; Type: ACL; Schema: public; Owner: postgres
--

GRANT SELECT,USAGE ON SEQUENCE public.category_keywords_keyword_id_seq TO iskonek_user;


--
-- TOC entry 5143 (class 0 OID 0)
-- Dependencies: 228
-- Name: TABLE item_custody; Type: ACL; Schema: public; Owner: postgres
--

GRANT SELECT,INSERT,DELETE,UPDATE ON TABLE public.item_custody TO iskonek_user;


--
-- TOC entry 5145 (class 0 OID 0)
-- Dependencies: 227
-- Name: SEQUENCE item_custody_custody_id_seq; Type: ACL; Schema: public; Owner: postgres
--

GRANT SELECT,USAGE ON SEQUENCE public.item_custody_custody_id_seq TO iskonek_user;


--
-- TOC entry 5146 (class 0 OID 0)
-- Dependencies: 232
-- Name: TABLE notifications; Type: ACL; Schema: public; Owner: postgres
--

GRANT SELECT,INSERT,DELETE,UPDATE ON TABLE public.notifications TO iskonek_user;


--
-- TOC entry 5148 (class 0 OID 0)
-- Dependencies: 231
-- Name: SEQUENCE notifications_notification_id_seq; Type: ACL; Schema: public; Owner: postgres
--

GRANT SELECT,USAGE ON SEQUENCE public.notifications_notification_id_seq TO iskonek_user;


--
-- TOC entry 5149 (class 0 OID 0)
-- Dependencies: 226
-- Name: TABLE reports; Type: ACL; Schema: public; Owner: postgres
--

GRANT SELECT,INSERT,DELETE,UPDATE ON TABLE public.reports TO iskonek_user;


--
-- TOC entry 5151 (class 0 OID 0)
-- Dependencies: 225
-- Name: SEQUENCE reports_report_id_seq; Type: ACL; Schema: public; Owner: postgres
--

GRANT SELECT,USAGE ON SEQUENCE public.reports_report_id_seq TO iskonek_user;


--
-- TOC entry 5152 (class 0 OID 0)
-- Dependencies: 230
-- Name: TABLE status_history; Type: ACL; Schema: public; Owner: postgres
--

GRANT SELECT,INSERT,DELETE,UPDATE ON TABLE public.status_history TO iskonek_user;


--
-- TOC entry 5154 (class 0 OID 0)
-- Dependencies: 229
-- Name: SEQUENCE status_history_history_id_seq; Type: ACL; Schema: public; Owner: postgres
--

GRANT SELECT,USAGE ON SEQUENCE public.status_history_history_id_seq TO iskonek_user;


--
-- TOC entry 5155 (class 0 OID 0)
-- Dependencies: 220
-- Name: TABLE users; Type: ACL; Schema: public; Owner: postgres
--

GRANT SELECT,INSERT,DELETE,UPDATE ON TABLE public.users TO iskonek_user;


--
-- TOC entry 5157 (class 0 OID 0)
-- Dependencies: 219
-- Name: SEQUENCE users_user_id_seq; Type: ACL; Schema: public; Owner: postgres
--

GRANT SELECT,USAGE ON SEQUENCE public.users_user_id_seq TO iskonek_user;


-- Completed on 2026-12-13 21:18:59

--
-- PostgreSQL database dump complete
--

\unrestrict StwV99kVCx6if77ZdU7UjJUWuWijMdzdC7870j90AeBsKK53Cv9EpXcJ7LIsSCa


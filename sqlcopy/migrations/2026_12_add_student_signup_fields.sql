-- Required by the current ISKONEK student signup/repository code.
-- Safe for existing admin rows: new profile columns are nullable initially.
ALTER TABLE public.users
    ADD COLUMN IF NOT EXISTS student_number character varying(50),
    ADD COLUMN IF NOT EXISTS first_name character varying(100),
    ADD COLUMN IF NOT EXISTS last_name character varying(100),
    ADD COLUMN IF NOT EXISTS contact character varying(20),
    ADD COLUMN IF NOT EXISTS program character varying(100),
    ADD COLUMN IF NOT EXISTS section character varying(50);

-- Prevent duplicate student numbers while allowing existing legacy rows to remain NULL.
CREATE UNIQUE INDEX IF NOT EXISTS users_student_number_unique
    ON public.users (UPPER(student_number))
    WHERE student_number IS NOT NULL AND student_number <> '';

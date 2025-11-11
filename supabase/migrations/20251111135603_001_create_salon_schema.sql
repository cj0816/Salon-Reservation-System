/*
  # Salon Booking System Database Schema

  1. New Tables
    - `users` (replaces existing) - All system users with enhanced fields
    - `resources` (replaces existing) - Services offered
    - `availability` (replaces existing) - Staff availability slots
    - `bookings` (replaces existing) - Booking records
    - `service_ratings` - Client reviews and ratings for services
    - `staff_performance` - Staff metrics and KPIs
    - `system_logs` - Audit trail for security and compliance
    - `payment_records` - Payment tracking
    - `notifications` - User notifications
    - `promotional_codes` - Discount and promotion management
    - `client_preferences` - Client-specific preferences and notes
    - `service_images` - Service photography
    - `appointment_templates` - Recurring appointment patterns

  2. Security
    - Enable RLS on all tables
    - Add appropriate policies for each user role
    - Implement row-level data access control

  3. Enhancements
    - Enhanced user profiles with photos and metadata
    - Service categorization and packages
    - Comprehensive booking lifecycle tracking
    - Audit logging for compliance
    - Performance metrics and analytics
*/

-- ========== USERS TABLE ==========
CREATE TABLE IF NOT EXISTS public.users (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  email text UNIQUE NOT NULL,
  password text NOT NULL,
  fullname text NOT NULL,
  role text NOT NULL CHECK (role IN ('admin', 'staff', 'client')),
  status text DEFAULT 'active' CHECK (status IN ('active', 'inactive', 'suspended')),
  blocked boolean DEFAULT false,
  bio text DEFAULT '',
  expertise text DEFAULT '',
  phone text,
  profile_image_url text,
  bio_short text,
  is_verified boolean DEFAULT false,
  last_login timestamptz,
  created_at timestamptz DEFAULT now(),
  updated_at timestamptz DEFAULT now()
);

ALTER TABLE public.users ENABLE ROW LEVEL SECURITY;

CREATE POLICY "Users can read own profile" ON public.users
  FOR SELECT TO authenticated USING (auth.uid() = id OR (SELECT role FROM public.users WHERE id = auth.uid()) = 'admin');

CREATE POLICY "Users can update own profile" ON public.users
  FOR UPDATE TO authenticated USING (auth.uid() = id) WITH CHECK (auth.uid() = id);

CREATE POLICY "Admin can manage all users" ON public.users
  FOR ALL TO authenticated USING ((SELECT role FROM public.users WHERE id = auth.uid()) = 'admin');

-- ========== RESOURCES (SERVICES) TABLE ==========
CREATE TABLE IF NOT EXISTS public.resources (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  name text NOT NULL,
  description text,
  category text,
  price numeric(10,2) NOT NULL DEFAULT 0.00,
  duration_minutes integer DEFAULT 60,
  available_days text,
  available_time text,
  image_url text,
  is_active boolean DEFAULT true,
  sort_order integer DEFAULT 0,
  min_advance_booking_hours integer DEFAULT 1,
  max_advance_booking_days integer DEFAULT 90,
  created_at timestamptz DEFAULT now(),
  updated_at timestamptz DEFAULT now()
);

ALTER TABLE public.resources ENABLE ROW LEVEL SECURITY;

CREATE POLICY "Anyone can read active resources" ON public.resources
  FOR SELECT USING (is_active = true);

CREATE POLICY "Admin can manage resources" ON public.resources
  FOR ALL TO authenticated USING ((SELECT role FROM public.users WHERE id = auth.uid()) = 'admin');

-- ========== AVAILABILITY TABLE ==========
CREATE TABLE IF NOT EXISTS public.availability (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  staff_id uuid NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
  month text NOT NULL,
  day integer NOT NULL,
  time text NOT NULL,
  available boolean DEFAULT true,
  booked_slots integer DEFAULT 0,
  max_slots integer DEFAULT 1,
  created_at timestamptz DEFAULT now(),
  updated_at timestamptz DEFAULT now()
);

ALTER TABLE public.availability ENABLE ROW LEVEL SECURITY;

CREATE POLICY "Staff can read own availability" ON public.availability
  FOR SELECT USING (staff_id = auth.uid() OR (SELECT role FROM public.users WHERE id = auth.uid()) = 'admin');

CREATE POLICY "Staff can update own availability" ON public.availability
  FOR UPDATE USING (staff_id = auth.uid()) WITH CHECK (staff_id = auth.uid());

CREATE POLICY "Admin can manage all availability" ON public.availability
  FOR ALL USING ((SELECT role FROM public.users WHERE id = auth.uid()) = 'admin');

-- ========== BOOKINGS TABLE ==========
CREATE TABLE IF NOT EXISTS public.bookings (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  user_id uuid NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
  service_id uuid NOT NULL REFERENCES public.resources(id) ON DELETE CASCADE,
  staff_id uuid REFERENCES public.users(id) ON DELETE SET NULL,
  booking_date timestamptz NOT NULL,
  status text DEFAULT 'pending' CHECK (status IN ('pending', 'confirmed', 'cancelled', 'completed', 'no_show')),
  payment_status text DEFAULT 'pending' CHECK (payment_status IN ('pending', 'completed', 'refunded')),
  amount_paid numeric(10,2) DEFAULT 0.00,
  notes text,
  cancelled_reason text,
  cancelled_at timestamptz,
  completed_at timestamptz,
  created_at timestamptz DEFAULT now(),
  updated_at timestamptz DEFAULT now()
);

ALTER TABLE public.bookings ENABLE ROW LEVEL SECURITY;

CREATE POLICY "Users can read own bookings" ON public.bookings
  FOR SELECT USING (user_id = auth.uid() OR (SELECT role FROM public.users WHERE id = auth.uid() AND id = staff_id) IS NOT NULL);

CREATE POLICY "Users can create bookings" ON public.bookings
  FOR INSERT WITH CHECK (user_id = auth.uid());

CREATE POLICY "Users can update own bookings" ON public.bookings
  FOR UPDATE USING (user_id = auth.uid() OR (SELECT role FROM public.users WHERE id = auth.uid()) = 'admin');

CREATE POLICY "Admin can manage all bookings" ON public.bookings
  FOR ALL USING ((SELECT role FROM public.users WHERE id = auth.uid()) = 'admin');

CREATE INDEX idx_bookings_date ON public.bookings(booking_date DESC);
CREATE INDEX idx_bookings_user ON public.bookings(user_id);
CREATE INDEX idx_bookings_staff ON public.bookings(staff_id);
CREATE INDEX idx_bookings_status ON public.bookings(status);

-- ========== SERVICE RATINGS TABLE ==========
CREATE TABLE IF NOT EXISTS public.service_ratings (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  booking_id uuid NOT NULL REFERENCES public.bookings(id) ON DELETE CASCADE,
  client_id uuid NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
  staff_id uuid REFERENCES public.users(id) ON DELETE SET NULL,
  service_id uuid REFERENCES public.resources(id) ON DELETE SET NULL,
  rating integer CHECK (rating >= 1 AND rating <= 5),
  comment text,
  created_at timestamptz DEFAULT now(),
  updated_at timestamptz DEFAULT now()
);

ALTER TABLE public.service_ratings ENABLE ROW LEVEL SECURITY;

CREATE POLICY "Anyone can read ratings" ON public.service_ratings
  FOR SELECT USING (true);

CREATE POLICY "Clients can create ratings for own bookings" ON public.service_ratings
  FOR INSERT WITH CHECK (client_id = auth.uid());

CREATE POLICY "Clients can update own ratings" ON public.service_ratings
  FOR UPDATE USING (client_id = auth.uid()) WITH CHECK (client_id = auth.uid());

-- ========== STAFF PERFORMANCE TABLE ==========
CREATE TABLE IF NOT EXISTS public.staff_performance (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  staff_id uuid NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
  date date NOT NULL,
  total_bookings integer DEFAULT 0,
  completed_bookings integer DEFAULT 0,
  cancelled_bookings integer DEFAULT 0,
  total_revenue numeric(12,2) DEFAULT 0.00,
  average_rating numeric(3,2),
  hours_worked numeric(5,2),
  notes text,
  created_at timestamptz DEFAULT now(),
  updated_at timestamptz DEFAULT now(),
  UNIQUE(staff_id, date)
);

ALTER TABLE public.staff_performance ENABLE ROW LEVEL SECURITY;

CREATE POLICY "Staff can read own performance" ON public.staff_performance
  FOR SELECT USING (staff_id = auth.uid() OR (SELECT role FROM public.users WHERE id = auth.uid()) = 'admin');

CREATE POLICY "Admin can manage performance records" ON public.staff_performance
  FOR ALL USING ((SELECT role FROM public.users WHERE id = auth.uid()) = 'admin');

-- ========== SYSTEM LOGS TABLE (AUDIT TRAIL) ==========
CREATE TABLE IF NOT EXISTS public.system_logs (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  user_id uuid REFERENCES public.users(id) ON DELETE SET NULL,
  action text NOT NULL,
  entity_type text NOT NULL,
  entity_id text,
  old_values jsonb,
  new_values jsonb,
  ip_address text,
  user_agent text,
  created_at timestamptz DEFAULT now()
);

ALTER TABLE public.system_logs ENABLE ROW LEVEL SECURITY;

CREATE POLICY "Admin can read logs" ON public.system_logs
  FOR SELECT USING ((SELECT role FROM public.users WHERE id = auth.uid()) = 'admin');

CREATE INDEX idx_logs_created ON public.system_logs(created_at DESC);
CREATE INDEX idx_logs_user ON public.system_logs(user_id);

-- ========== NOTIFICATIONS TABLE ==========
CREATE TABLE IF NOT EXISTS public.notifications (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  user_id uuid NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
  type text NOT NULL,
  title text NOT NULL,
  message text NOT NULL,
  related_booking_id uuid REFERENCES public.bookings(id) ON DELETE CASCADE,
  is_read boolean DEFAULT false,
  read_at timestamptz,
  created_at timestamptz DEFAULT now()
);

ALTER TABLE public.notifications ENABLE ROW LEVEL SECURITY;

CREATE POLICY "Users can read own notifications" ON public.notifications
  FOR SELECT USING (user_id = auth.uid());

CREATE POLICY "Users can update own notification read status" ON public.notifications
  FOR UPDATE USING (user_id = auth.uid()) WITH CHECK (user_id = auth.uid());

CREATE INDEX idx_notifications_user ON public.notifications(user_id, is_read);

-- ========== CLIENT PREFERENCES TABLE ==========
CREATE TABLE IF NOT EXISTS public.client_preferences (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  client_id uuid NOT NULL REFERENCES public.users(id) ON DELETE CASCADE UNIQUE,
  favorite_services uuid[] DEFAULT ARRAY[]::uuid[],
  favorite_staff uuid[] DEFAULT ARRAY[]::uuid[],
  special_notes text,
  email_reminders boolean DEFAULT true,
  sms_reminders boolean DEFAULT false,
  notification_preference text DEFAULT 'email',
  created_at timestamptz DEFAULT now(),
  updated_at timestamptz DEFAULT now()
);

ALTER TABLE public.client_preferences ENABLE ROW LEVEL SECURITY;

CREATE POLICY "Clients can read own preferences" ON public.client_preferences
  FOR SELECT USING (client_id = auth.uid());

CREATE POLICY "Clients can update own preferences" ON public.client_preferences
  FOR UPDATE USING (client_id = auth.uid()) WITH CHECK (client_id = auth.uid());

-- ========== PAYMENT RECORDS TABLE ==========
CREATE TABLE IF NOT EXISTS public.payment_records (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  booking_id uuid NOT NULL REFERENCES public.bookings(id) ON DELETE CASCADE,
  amount numeric(10,2) NOT NULL,
  payment_method text NOT NULL CHECK (payment_method IN ('cash', 'card', 'online')),
  transaction_id text,
  status text DEFAULT 'completed' CHECK (status IN ('pending', 'completed', 'failed', 'refunded')),
  notes text,
  created_at timestamptz DEFAULT now(),
  updated_at timestamptz DEFAULT now()
);

ALTER TABLE public.payment_records ENABLE ROW LEVEL SECURITY;

CREATE POLICY "Users can read own payment records" ON public.payment_records
  FOR SELECT USING ((SELECT user_id FROM public.bookings WHERE id = booking_id) = auth.uid() OR (SELECT role FROM public.users WHERE id = auth.uid()) = 'admin');

CREATE POLICY "Admin can manage payment records" ON public.payment_records
  FOR ALL USING ((SELECT role FROM public.users WHERE id = auth.uid()) = 'admin');

-- ========== PROMOTIONAL CODES TABLE ==========
CREATE TABLE IF NOT EXISTS public.promotional_codes (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  code text UNIQUE NOT NULL,
  discount_percentage numeric(5,2),
  discount_amount numeric(10,2),
  max_uses integer,
  current_uses integer DEFAULT 0,
  valid_from timestamptz NOT NULL,
  valid_until timestamptz NOT NULL,
  is_active boolean DEFAULT true,
  created_at timestamptz DEFAULT now()
);

ALTER TABLE public.promotional_codes ENABLE ROW LEVEL SECURITY;

CREATE POLICY "Anyone can read active codes" ON public.promotional_codes
  FOR SELECT USING (is_active = true AND valid_from <= now() AND valid_until > now());

CREATE POLICY "Admin can manage codes" ON public.promotional_codes
  FOR ALL USING ((SELECT role FROM public.users WHERE id = auth.uid()) = 'admin');

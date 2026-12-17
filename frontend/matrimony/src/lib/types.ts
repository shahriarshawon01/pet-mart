export interface Lookup { id: number; name: string; bn_name?: string | null }
export interface Place { id: number; parent_id: number | null; name: string; bn_name?: string | null }
export interface Question { key: string; section: string; label: string; label_bn?: string; type: 'select' | 'multiselect' | 'text' | 'textarea'; options: string[] | null; is_required: boolean }

export interface Lookups {
  religions: Lookup[]; castes: Lookup[]; education_levels: Lookup[]; occupations: Lookup[]; income_ranges: Lookup[];
  report_reasons: Lookup[]; countries: (Lookup & { iso2: string })[];
  locations: { divisions: Place[]; districts: Place[]; areas: Place[] };
  questions: Question[]; marital_statuses: string[]; created_for: string[]; blood_groups: string[]; max_photos: number;
}

export interface ProfileCard {
  code: string; name: string; gender: 'male' | 'female'; age: number; height_cm: number | null; marital_status: string;
  religion: Lookup | null; occupation: Lookup | null; location: { location?: Lookup; country?: Lookup } | null;
  is_verified: boolean; photo: string | null; photo_locked: boolean;
  /** 16 px data URI of a locked photo, shown blurred. */
  photo_preview?: string | null;
  /** Why the photo is locked: guest, owner keeps photos for accepted interests, or a paid plan is needed. */
  photo_lock?: 'login' | 'private' | 'plan' | null;
}

export interface ContactDetails { name: string | null; relation: string | null; phone: string | null; email: string | null; is_guardian: boolean }

export interface ProfileDetail extends ProfileCard {
  guest?: boolean;
  /** Only on someone else's profile: whether this open spent a view, and how many are left (null = unlimited). */
  view_credit?: { spent: boolean; remaining: number | null };
  created_for?: string; weight_kg?: number | null; blood_group?: string | null; caste?: Lookup | null; children_count?: number | null;
  occupation_detail?: string | null; income_range?: Lookup | null; family_type?: string | null; family_economic_status?: string | null;
  about?: string | null; permanent_location?: { location?: Lookup; country?: Lookup } | null;
  educations?: { level: Lookup | null; subject: string | null; institution: string | null; passing_year: number | null; result: string | null }[];
  family?: { relation: string; occupation: Lookup | null; occupation_detail: string | null; is_alive: boolean | null; marital_status: string | null; note: string | null }[];
  answers?: { key: string; section: string; question: string; question_bn?: string; value: string | string[] | null }[];
  photos?: string[]; photo_count?: number; last_active_at?: string | null;
  contact?: { status: 'locked' | 'pending' | 'approved' | 'declined' | 'expired'; details: ContactDetails | null };
  connected?: boolean;
}

export type ProfileStatus = 'draft' | 'pending' | 'active' | 'rejected' | 'hidden' | 'suspended';

export interface Address { country_id: number | null; location_id: number | null; address_line: string | null; residency_status: string | null }

export interface OwnProfile {
  id: number; code: string; status: ProfileStatus; rejection_reason: string | null; completeness_percent: number;
  photo_visibility: 'all' | 'members' | 'accepted';
  basic: Record<string, any> & { display_name: string; gender: 'male' | 'female'; birth_date: string; marital_status: string };
  addresses: { present?: Address; permanent?: Address };
  educations: { education_level_id: number; subject: string | null; institution: string | null; passing_year: number | null; result: string | null }[];
  family: { relation: string; occupation_id: number | null; occupation_detail: string | null; is_alive: boolean | null; marital_status: string | null; note: string | null }[];
  answers: Record<string, string | string[] | null>;
  preference: { age_min?: number | null; age_max?: number | null; height_min_cm?: number | null; height_max_cm?: number | null; note?: string | null; religion_ids: number[]; education_level_ids: number[]; location_ids: number[]; marital_statuses: string[] };
  contact: { phone: string; email: string | null; guardian_name: string | null; guardian_relation: string | null; guardian_phone: string | null; show_guardian_instead: boolean } | null;
  photos: { id: number; url: string | null; is_primary: boolean; status: 'pending' | 'approved' | 'rejected'; rejection_reason: string | null }[];
  pending_revision: { sections: string[]; submitted_at: string | null } | null;
  verification: { status: 'pending' | 'approved' | 'rejected'; note: string | null } | null;
  is_verified: boolean;
  view_as_others: ProfileDetail;
}

export interface Entitlement { type: 'quota' | 'boolean'; quota: number | null; used: number; remaining: number | null }

export interface Me {
  user: { id: number; name: string; phone: string };
  profile: OwnProfile | null;
  missing: string[] | null;
  entitlements: Record<string, Entitlement>;
}

/** kind 'pack' = a top-up (extra credits added to the running plan, no end date of its own). */
export interface Plan {
  id: number; code: string; kind: 'plan' | 'pack'; name: string; description: string | null; price: number; currency: string; duration_days: number | null;
  features: { key: string; name: string; type: 'quota' | 'boolean'; quota: number | null }[];
}

/** `available` false = shown greyed out, with no number (off, or no number set in admin yet). */
export interface PaymentMethod { id: number; key: string; display_name: string; available: boolean; account_number: string | null; account_type: string | null; instructions: string | null }

/**
 * Centralized mock data for all frontend modules.
 * When the backend is ready, replace these with real API calls
 * inside the corresponding service files.
 */

// ─── Announcements ────────────────────────────────────────────────────────────
export const mockAnnouncements = [
  {
    id: 1,
    title: 'PUPCET 2025 Results Now Available',
    slug: 'pupcet-2025-results-now-available',
    content:
      'The results for the Polytechnic University of the Philippines College Entrance Test (PUPCET) for Academic Year 2025–2026 are now available. Qualified applicants may check their results using their examination number and date of birth.',
    category: 'results',
    is_pinned: true,
    is_published: true,
    published_at: '2025-03-15T08:00:00Z',
    expires_at: null,
    created_by: 1,
    created_at: '2025-03-14T10:00:00Z',
  },
  {
    id: 2,
    title: 'Online Enrollment for Qualified Applicants: May 5–16, 2025',
    slug: 'online-enrollment-qualified-applicants',
    content:
      'Qualified applicants are advised to proceed with online enrollment from May 5 to May 16, 2025. Please prepare your required documents and visit the official PUP enrollment portal.',
    category: 'schedule',
    is_pinned: true,
    is_published: true,
    published_at: '2025-04-01T08:00:00Z',
    expires_at: '2025-05-16T23:59:00Z',
    created_by: 1,
    created_at: '2025-04-01T08:00:00Z',
  },
  {
    id: 3,
    title: 'Important: Submission of Senior High School Documents',
    slug: 'submission-shs-documents',
    content:
      'All qualified applicants must submit certified true copies of their Senior High School documents during enrollment. Failure to present required documents will result in disqualification.',
    category: 'important',
    is_pinned: false,
    is_published: true,
    published_at: '2025-04-05T08:00:00Z',
    expires_at: null,
    created_by: 1,
    created_at: '2025-04-05T08:00:00Z',
  },
  {
    id: 4,
    title: 'PUPVerify Portal Maintenance – April 20, 2025',
    slug: 'portal-maintenance-april-2025',
    content:
      'The PUPVerify portal will undergo scheduled maintenance on April 20, 2025 from 12:00 AM to 6:00 AM. The results checking service will be temporarily unavailable during this period.',
    category: 'general',
    is_pinned: false,
    is_published: true,
    published_at: '2025-04-15T08:00:00Z',
    expires_at: '2025-04-21T00:00:00Z',
    created_by: 2,
    created_at: '2025-04-15T08:00:00Z',
  },
];

// ─── Important Dates ──────────────────────────────────────────────────────────
export const mockImportantDates = [
  { label: 'PUPCET Examination Date',       date: 'February 16, 2025', status: 'past' },
  { label: 'Results Release',                date: 'March 15, 2025',    status: 'past' },
  { label: 'Online Enrollment Period',       date: 'May 5–16, 2025',    status: 'upcoming' },
  { label: 'Document Submission Deadline',   date: 'May 20, 2025',      status: 'upcoming' },
  { label: 'Start of Classes (AY 2025–26)',  date: 'August 4, 2025',    status: 'upcoming' },
];

// ─── FAQ ──────────────────────────────────────────────────────────────────────
export const mockFAQs = [
  {
    question: 'How do I check my examination result?',
    answer:
      'Enter your Examination Number and Date of Birth in the Results Checker. These details are printed on your PUPCET admission slip.',
  },
  {
    question: 'What does my result status mean?',
    answer:
      'PASSED means you qualified and are eligible for enrollment. FAILED means your score did not meet the cutoff. PENDING means your result has not been released yet. ON HOLD means your result requires further review.',
  },
  {
    question: 'I passed. What do I do next?',
    answer:
      'Visit the online enrollment portal during the enrollment period with your examination number and the required documents. Check the Announcements section for the exact enrollment schedule.',
  },
  {
    question: 'What documents do I need for enrollment?',
    answer:
      'You will need your original Grade 12 report card or diploma, PSA birth certificate, 2×2 ID photos, and your PUPCET result slip. Additional documents may be required depending on your program.',
  },
  {
    question: 'I forgot my examination number. What should I do?',
    answer:
      'Your examination number is printed on your PUPCET admission slip. If you cannot locate it, contact the PUP Office of Admissions directly.',
  },
  {
    question: 'Can I apply to multiple programs?',
    answer:
      'Applicants are assigned to a qualified program based on their PUPCET score and program availability. Contact the Admissions Office for clarification.',
  },
];

// ─── Programs ─────────────────────────────────────────────────────────────────
export const mockPrograms = [
  { id: 1, code: 'BSCS',  name: 'Bachelor of Science in Computer Science',          college: 'College of Computer and Information Sciences', campus: 'Sta. Mesa', pupcet_cutoff: 75.00, slots: 120, is_active: true },
  { id: 2, code: 'BSIT',  name: 'Bachelor of Science in Information Technology',    college: 'College of Computer and Information Sciences', campus: 'Sta. Mesa', pupcet_cutoff: 72.00, slots: 150, is_active: true },
  { id: 3, code: 'BSCE',  name: 'Bachelor of Science in Civil Engineering',         college: 'College of Engineering',                      campus: 'Sta. Mesa', pupcet_cutoff: 78.00, slots: 100, is_active: true },
  { id: 4, code: 'BSEE',  name: 'Bachelor of Science in Electrical Engineering',    college: 'College of Engineering',                      campus: 'Sta. Mesa', pupcet_cutoff: 76.00, slots: 100, is_active: true },
  { id: 5, code: 'BSME',  name: 'Bachelor of Science in Mechanical Engineering',    college: 'College of Engineering',                      campus: 'Sta. Mesa', pupcet_cutoff: 76.00, slots: 100, is_active: true },
  { id: 6, code: 'BSA',   name: 'Bachelor of Science in Accountancy',               college: 'College of Business',                         campus: 'Sta. Mesa', pupcet_cutoff: 74.00, slots: 130, is_active: true },
  { id: 7, code: 'BSED',  name: 'Bachelor of Secondary Education',                 college: 'College of Education',                        campus: 'Sta. Mesa', pupcet_cutoff: 70.00, slots: 80,  is_active: true },
  { id: 8, code: 'BSPSYCH', name: 'Bachelor of Science in Psychology',             college: 'College of Social Sciences',                  campus: 'Sta. Mesa', pupcet_cutoff: 71.00, slots: 80,  is_active: true },
];

// ─── Examinations ─────────────────────────────────────────────────────────────
export const mockExaminations = [
  {
    id: 1,
    code: 'PUPCET-2025-A',
    name: 'PUPCET Academic Year 2025–2026 (Batch A)',
    school_year: '2025-2026',
    batch_number: 'Batch A',
    exam_date: '2025-02-16',
    results_release_at: '2025-03-15T08:00:00Z',
    status: 'published',
    description: 'Main entrance examination for AY 2025–2026 first batch.',
    created_at: '2025-01-01T00:00:00Z',
  },
  {
    id: 2,
    code: 'PUPCET-2025-B',
    name: 'PUPCET Academic Year 2025–2026 (Batch B)',
    school_year: '2025-2026',
    batch_number: 'Batch B',
    exam_date: '2025-03-02',
    results_release_at: '2025-04-01T08:00:00Z',
    status: 'published',
    description: 'Second batch entrance examination for AY 2025–2026.',
    created_at: '2025-01-01T00:00:00Z',
  },
  {
    id: 3,
    code: 'PUPCET-2026-A',
    name: 'PUPCET Academic Year 2026–2027 (Batch A)',
    school_year: '2026-2027',
    batch_number: 'Batch A',
    exam_date: '2026-02-15',
    results_release_at: null,
    status: 'scheduled',
    description: 'Upcoming entrance examination for AY 2026–2027.',
    created_at: '2025-06-01T00:00:00Z',
  },
];

// ─── Applicants ───────────────────────────────────────────────────────────────
export const mockApplicants = [
  { id: 1,  examination_number: 'PUP-2025-00001', surname: 'Dela Cruz',  first_name: 'Juan',      middle_name: 'Santos',   date_of_birth: '2007-04-15', email: 'juan.delacruz@email.com', shs_school: 'Pasig City Science High School', strand: 'STEM', school_year: '2025-2026', batch_number: 'Batch A' },
  { id: 2,  examination_number: 'PUP-2025-00002', surname: 'Reyes',      first_name: 'Maria',     middle_name: 'Garcia',   date_of_birth: '2007-08-22', email: 'maria.reyes@email.com',   shs_school: 'Quezon City Science High School', strand: 'STEM', school_year: '2025-2026', batch_number: 'Batch A' },
  { id: 3,  examination_number: 'PUP-2025-00003', surname: 'Santos',     first_name: 'Jose',      middle_name: 'Bautista', date_of_birth: '2006-12-05', email: 'jose.santos@email.com',   shs_school: 'Manila Science High School', strand: 'HUMSS', school_year: '2025-2026', batch_number: 'Batch A' },
  { id: 4,  examination_number: 'PUP-2025-00004', surname: 'Gomez',      first_name: 'Ana',       middle_name: 'Lopez',    date_of_birth: '2007-03-18', email: 'ana.gomez@email.com',     shs_school: 'Caloocan National Science and Technology HS', strand: 'ABM', school_year: '2025-2026', batch_number: 'Batch A' },
  { id: 5,  examination_number: 'PUP-2025-00005', surname: 'Torres',     first_name: 'Miguel',    middle_name: 'Cruz',     date_of_birth: '2007-06-30', email: 'miguel.torres@email.com', shs_school: 'Marikina Science High School', strand: 'STEM', school_year: '2025-2026', batch_number: 'Batch A' },
  { id: 6,  examination_number: 'PUP-2025-00006', surname: 'Lim',        first_name: 'Carla',     middle_name: 'Tan',      date_of_birth: '2006-09-11', email: 'carla.lim@email.com',     shs_school: 'Valenzuela City Senior High School', strand: 'GAS', school_year: '2025-2026', batch_number: 'Batch A' },
  { id: 7,  examination_number: 'PUP-2025-00007', surname: 'Mendoza',    first_name: 'Paolo',     middle_name: 'Rivera',   date_of_birth: '2007-01-25', email: 'paolo.mendoza@email.com', shs_school: 'Pasay City East High School', strand: 'STEM', school_year: '2025-2026', batch_number: 'Batch A' },
  { id: 8,  examination_number: 'PUP-2025-00008', surname: 'Garcia',     first_name: 'Kristine',  middle_name: 'Flores',   date_of_birth: '2007-07-04', email: null,                      shs_school: 'Taguig City Senior High School', strand: 'ABM', school_year: '2025-2026', batch_number: 'Batch A' },
  { id: 9,  examination_number: 'PUP-2025-00009', surname: 'Ramos',      first_name: 'Marco',     middle_name: null,       date_of_birth: '2006-11-14', email: 'marco.ramos@email.com',   shs_school: 'Las Piñas National High School', strand: 'STEM', school_year: '2025-2026', batch_number: 'Batch A' },
  { id: 10, examination_number: 'PUP-2025-00010', surname: 'Villanueva', first_name: 'Stephanie', middle_name: 'Navarro',  date_of_birth: '2007-05-29', email: 'steph.villanueva@email.com', shs_school: 'Muntinlupa National High School', strand: 'GAS', school_year: '2025-2026', batch_number: 'Batch A' },
];

// ─── Examination Results ──────────────────────────────────────────────────────
export const mockResults = [
  { id: 1,  applicant_id: 1,  examination_id: 1, program_id: 1, status: 'PASSED',   pupcet_total_score: 82.50, remarks: null,                   released_at: '2025-03-15T08:00:00Z' },
  { id: 2,  applicant_id: 2,  examination_id: 1, program_id: 2, status: 'PASSED',   pupcet_total_score: 78.00, remarks: null,                   released_at: '2025-03-15T08:00:00Z' },
  { id: 3,  applicant_id: 3,  examination_id: 1, program_id: null, status: 'FAILED', pupcet_total_score: 61.00, remarks: 'Score below minimum cutoff.', released_at: '2025-03-15T08:00:00Z' },
  { id: 4,  applicant_id: 4,  examination_id: 1, program_id: 6, status: 'PASSED',   pupcet_total_score: 74.50, remarks: null,                   released_at: '2025-03-15T08:00:00Z' },
  { id: 5,  applicant_id: 5,  examination_id: 1, program_id: 3, status: 'PASSED',   pupcet_total_score: 80.00, remarks: null,                   released_at: '2025-03-15T08:00:00Z' },
  { id: 6,  applicant_id: 6,  examination_id: 1, program_id: null, status: 'FAILED', pupcet_total_score: 65.50, remarks: 'Score below minimum cutoff.', released_at: '2025-03-15T08:00:00Z' },
  { id: 7,  applicant_id: 7,  examination_id: 1, program_id: 1, status: 'PASSED',   pupcet_total_score: 77.25, remarks: null,                   released_at: '2025-03-15T08:00:00Z' },
  { id: 8,  applicant_id: 8,  examination_id: 1, program_id: null, status: 'PENDING', pupcet_total_score: null, remarks: 'Awaiting score validation.', released_at: null },
  { id: 9,  applicant_id: 9,  examination_id: 1, program_id: null, status: 'ON_HOLD', pupcet_total_score: 73.00, remarks: 'Document verification pending.', released_at: null },
  { id: 10, applicant_id: 10, examination_id: 1, program_id: null, status: 'PENDING', pupcet_total_score: null, remarks: null,                  released_at: null },
];

// ─── Users (Admin Accounts) ───────────────────────────────────────────────────
export const mockUsers = [
  { id: 1, name: 'Super Administrator', email: 'superadmin@pup.edu.ph', role: 'super_admin', is_active: true, last_login_at: '2025-04-10T14:30:00Z', created_at: '2025-01-01T00:00:00Z' },
  { id: 2, name: 'Admissions Admin',    email: 'admissions@pup.edu.ph', role: 'admin',       is_active: true, last_login_at: '2025-04-11T09:15:00Z', created_at: '2025-01-05T00:00:00Z' },
  { id: 3, name: 'Records Staff',       email: 'records@pup.edu.ph',    role: 'staff',       is_active: true, last_login_at: '2025-04-10T16:00:00Z', created_at: '2025-01-10T00:00:00Z' },
  { id: 4, name: 'IT Staff',            email: 'itstaff@pup.edu.ph',    role: 'staff',       is_active: false, last_login_at: null,                  created_at: '2025-02-01T00:00:00Z' },
];

// ─── Audit Logs ───────────────────────────────────────────────────────────────
export const mockAuditLogs = [
  { id: 1,  user_id: 1, username: 'superadmin@pup.edu.ph', user_role: 'super_admin', log_category: 'AUTH',    action_type: 'LOGIN',         module_name: 'Authentication', description: 'Administrator logged in.',                    ip_address: '192.168.1.10', created_at: '2025-04-10T14:30:00Z' },
  { id: 2,  user_id: 2, username: 'admissions@pup.edu.ph', user_role: 'admin',       log_category: 'RESULTS', action_type: 'RESULTS_RELEASE', module_name: 'Results',      description: 'Released results for PUPCET-2025-A.',          ip_address: '192.168.1.11', created_at: '2025-03-15T08:05:00Z' },
  { id: 3,  user_id: 2, username: 'admissions@pup.edu.ph', user_role: 'admin',       log_category: 'APPLICANT', action_type: 'CREATE',       module_name: 'Applicants',   description: 'Added new applicant PUP-2025-00010.',          ip_address: '192.168.1.11', created_at: '2025-02-20T10:00:00Z' },
  { id: 4,  user_id: 3, username: 'records@pup.edu.ph',    user_role: 'staff',       log_category: 'RESULTS', action_type: 'UPDATE',         module_name: 'Results',      description: 'Updated result status for PUP-2025-00009.',    ip_address: '192.168.1.12', created_at: '2025-04-10T16:00:00Z' },
  { id: 5,  user_id: 1, username: 'superadmin@pup.edu.ph', user_role: 'super_admin', log_category: 'USER',    action_type: 'CREATE',         module_name: 'Users',        description: 'Created admin account: records@pup.edu.ph.',  ip_address: '192.168.1.10', created_at: '2025-01-10T09:00:00Z' },
  { id: 6,  user_id: 2, username: 'admissions@pup.edu.ph', user_role: 'admin',       log_category: 'ANNOUNCEMENT', action_type: 'PUBLISH',  module_name: 'Announcements', description: 'Published announcement: PUPCET 2025 Results.', ip_address: '192.168.1.11', created_at: '2025-03-15T08:00:00Z' },
  { id: 7,  user_id: 1, username: 'superadmin@pup.edu.ph', user_role: 'super_admin', log_category: 'USER',    action_type: 'UPDATE',         module_name: 'Users',        description: 'Deactivated account: itstaff@pup.edu.ph.',    ip_address: '192.168.1.10', created_at: '2025-04-01T11:00:00Z' },
  { id: 8,  user_id: 3, username: 'records@pup.edu.ph',    user_role: 'staff',       log_category: 'RESULTS', action_type: 'IMPORT',         module_name: 'Results',      description: 'Bulk imported 50 examination results.',        ip_address: '192.168.1.12', created_at: '2025-03-10T14:30:00Z' },
  { id: 9,  user_id: 2, username: 'admissions@pup.edu.ph', user_role: 'admin',       log_category: 'EXAM',    action_type: 'UPDATE',         module_name: 'Examinations', description: 'Updated examination status to published.',     ip_address: '192.168.1.11', created_at: '2025-03-14T17:00:00Z' },
  { id: 10, user_id: 1, username: 'superadmin@pup.edu.ph', user_role: 'super_admin', log_category: 'AUTH',    action_type: 'LOGIN',         module_name: 'Authentication', description: 'Administrator logged in.',                    ip_address: '192.168.1.10', created_at: '2025-04-10T14:30:00Z' },
];

// ─── Dashboard Stats ──────────────────────────────────────────────────────────
export const mockDashboardStats = {
  total_applicants: 10,
  total_examinations: 3,
  passed_count: 5,
  failed_count: 2,
  pending_count: 2,
  on_hold_count: 1,
  recent_activities: mockAuditLogs.slice(0, 5),
  results_by_status: [
    { status: 'PASSED',  count: 5 },
    { status: 'FAILED',  count: 2 },
    { status: 'PENDING', count: 2 },
    { status: 'ON_HOLD', count: 1 },
  ],
};

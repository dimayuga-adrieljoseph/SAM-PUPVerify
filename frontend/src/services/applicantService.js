/**
 * Applicant Service (Admin)
 *
 * Mock implementation. Replace with real API calls when backend is ready.
 * Expected endpoints: GET/POST/PUT/DELETE /api/admin/applicants
 */
import { delay } from '@/utils/helpers';
import { mockApplicants } from './mock/mockData';

// Local working copy so mutations don't break the shared mock
let applicants = [...mockApplicants];

export const applicantService = {
  async getAll({ search = '', page = 1, perPage = 10 } = {}) {
    await delay(500);
    let filtered = [...applicants];
    if (search) {
      const q = search.toLowerCase();
      filtered = filtered.filter(
        (a) =>
          a.examination_number.toLowerCase().includes(q) ||
          a.surname.toLowerCase().includes(q) ||
          a.first_name.toLowerCase().includes(q),
      );
    }
    const total = filtered.length;
    const data = filtered.slice((page - 1) * perPage, page * perPage);
    return { data, total, page, perPage, last_page: Math.ceil(total / perPage) };
  },

  async getById(id) {
    await delay(300);
    const applicant = applicants.find((a) => a.id === id);
    if (!applicant) throw new Error('Applicant not found.');
    return applicant;
  },

  async create(data) {
    await delay(600);
    const newApplicant = { id: Date.now(), ...data, created_at: new Date().toISOString() };
    applicants.push(newApplicant);
    return newApplicant;
  },

  async update(id, data) {
    await delay(600);
    const index = applicants.findIndex((a) => a.id === id);
    if (index === -1) throw new Error('Applicant not found.');
    applicants[index] = { ...applicants[index], ...data };
    return applicants[index];
  },

  async delete(id) {
    await delay(500);
    const index = applicants.findIndex((a) => a.id === id);
    if (index === -1) throw new Error('Applicant not found.');
    applicants.splice(index, 1);
    return { success: true };
  },
};

export default applicantService;

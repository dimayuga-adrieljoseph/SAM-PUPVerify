/**
 * Examination Service (Admin)
 *
 * Mock implementation.
 * Expected endpoints: GET/POST/PUT/DELETE /api/admin/examinations
 */
import { delay } from '@/utils/helpers';
import { mockExaminations } from './mock/mockData';

let examinations = [...mockExaminations];

export const examinationService = {
  async getAll() {
    await delay(500);
    return [...examinations];
  },

  async getById(id) {
    await delay(300);
    const exam = examinations.find((e) => e.id === id);
    if (!exam) throw new Error('Examination not found.');
    return exam;
  },

  async create(data) {
    await delay(600);
    const newExam = { id: Date.now(), ...data, created_at: new Date().toISOString() };
    examinations.push(newExam);
    return newExam;
  },

  async update(id, data) {
    await delay(600);
    const index = examinations.findIndex((e) => e.id === id);
    if (index === -1) throw new Error('Examination not found.');
    examinations[index] = { ...examinations[index], ...data };
    return examinations[index];
  },

  async delete(id) {
    await delay(500);
    const index = examinations.findIndex((e) => e.id === id);
    if (index === -1) throw new Error('Examination not found.');
    examinations.splice(index, 1);
    return { success: true };
  },
};

export default examinationService;

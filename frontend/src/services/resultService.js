/**
 * Result Service (Public & Admin)
 * Connected to POST /api/results/check, GET/POST/PUT/DELETE /api/admin/results, POST /api/admin/results/import
 */
import api from './api';

export const resultService = {
  /**
   * Look up an applicant's examination result (public).
   * @param {{ examination_number: string, date_of_birth: string }} payload
   * @returns {Promise<object>}
   */
  async checkResult(payload) {
    const { data } = await api.post('/results/check', {
      examination_number: payload.examination_number.trim(),
      date_of_birth: payload.date_of_birth,
    });
    return data;
  },

  /**
   * Fetch all results (admin).
   * @param {object} params
   * @returns {Promise<Array<object>>}
   */
  async getAllResults(params = {}) {
    const { data } = await api.get('/admin/results', {
      params: { per_page: 100, ...params },
    });
    return data.data ?? data;
  },

  /**
   * Create a result record (admin).
   */
  async createResult(payload) {
    const { data } = await api.post('/admin/results', payload);
    return data;
  },

  /**
   * Update a result record (admin).
   */
  async updateResult(id, payload) {
    const { data } = await api.put(`/admin/results/${id}`, payload);
    return data;
  },

  /**
   * Delete a result record (admin).
   */
  async deleteResult(id) {
    const { data } = await api.delete(`/admin/results/${id}`);
    return data;
  },

  /**
   * Bulk import examination results from a CSV file (admin).
   * @param {File} file
   * @param {number|string|null} examinationId
   */
  async importCsv(file, examinationId = null) {
    const formData = new FormData();
    formData.append('file', file);
    if (examinationId) {
      formData.append('examination_id', String(examinationId));
    }

    const { data } = await api.post('/admin/results/import', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    return data;
  },
};

export default resultService;

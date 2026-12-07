/**
 * Result Service (Public)
 *
 * Mock implementation. Replace with real API call when backend is ready.
 * Expected endpoint: POST /api/results/check
 */
import { delay } from '@/utils/helpers';
import { mockApplicants, mockResults, mockExaminations, mockPrograms } from './mock/mockData';

export const resultService = {
  /**
   * Look up an applicant's examination result.
   * @param {{ examination_number: string, date_of_birth: string }} payload
   * @returns {Promise<object>}
   */
  async checkResult(payload) {
    await delay(1200);

    const applicant = mockApplicants.find(
      (a) =>
        a.examination_number.toLowerCase() === payload.examination_number.trim().toLowerCase() &&
        a.date_of_birth === payload.date_of_birth,
    );

    if (!applicant) {
      throw {
        response: {
          status: 404,
          data: { message: 'No record found. Please verify your examination number and date of birth.' },
        },
      };
    }

    const result = mockResults.find((r) => r.applicant_id === applicant.id);
    if (!result) {
      throw {
        response: {
          status: 404,
          data: { message: 'No result record found for this applicant.' },
        },
      };
    }

    const examination = mockExaminations.find((e) => e.id === result.examination_id);
    const program = result.program_id ? mockPrograms.find((p) => p.id === result.program_id) : null;

    return {
      applicant: {
        full_name: [applicant.first_name, applicant.middle_name, applicant.surname]
          .filter(Boolean)
          .join(' '),
        examination_number: applicant.examination_number,
      },
      result: {
        status: result.status,
        pupcet_total_score: result.pupcet_total_score,
        remarks: result.remarks,
        released_at: result.released_at,
      },
      examination: {
        name: examination?.name,
        exam_date: examination?.exam_date,
        school_year: examination?.school_year,
      },
      program: program
        ? {
            code: program.code,
            name: program.name,
            college: program.college,
            campus: program.campus,
          }
        : null,
    };
  },

  /**
   * Fetch all results (admin).
   * Expected endpoint: GET /api/admin/results
   */
  async getAllResults() {
    await delay(600);
    return mockResults.map((r) => {
      const applicant = mockApplicants.find((a) => a.id === r.applicant_id);
      const examination = mockExaminations.find((e) => e.id === r.examination_id);
      const program = r.program_id ? mockPrograms.find((p) => p.id === r.program_id) : null;
      return {
        ...r,
        applicant_name: applicant
          ? `${applicant.first_name} ${applicant.surname}`
          : 'Unknown',
        examination_number: applicant?.examination_number,
        examination_name: examination?.name,
        program_name: program?.name ?? null,
      };
    });
  },

  /**
   * Update a result record (admin).
   * Expected endpoint: PUT /api/admin/results/:id
   */
  async updateResult(id, data) {
    await delay(600);
    const index = mockResults.findIndex((r) => r.id === id);
    if (index === -1) throw new Error('Result not found.');
    mockResults[index] = { ...mockResults[index], ...data };
    return mockResults[index];
  },
};

export default resultService;

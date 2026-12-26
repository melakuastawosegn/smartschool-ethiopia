import React, { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { studentsApi } from '../../api/financeApi';
import { formatDualDate } from '../../utils/ethiopianCalendar';

export default function StudentsView() {
  const { i18n, t } = useTranslation();
  const [students, setStudents] = useState([]);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    let active = true;
    studentsApi.list()
      .then((res) => active && setStudents(res.data || []))
      .catch((err) => active && setError(err.message))
      .finally(() => active && setLoading(false));
    return () => { active = false; };
  }, []);

  if (loading) return <div className="card"><div className="card__body">{t('app.loading')}</div></div>;
  if (error) return <div className="banner banner--danger">{error}</div>;

  return (
    <div className="card">
      <div className="card__header">
        <div>
          <h2 className="card__title">{t('nav.students')}</h2>
          <p className="card__subtitle">Read-safe directory (health &amp; discipline excluded per child-protection rule)</p>
        </div>
      </div>
      <div className="card__body table-wrap">
        <table className="table">
          <thead>
            <tr>
              <th>Admission No</th>
              <th>Student Name</th>
              <th>Grade</th>
              <th>Section</th>
              <th>Enrolled</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            {students.map((st) => (
              <tr key={st.id}>
                <td><code>{st.admission_no}</code></td>
                <td><strong>{st.full_name}</strong></td>
                <td>{st.grade_level}</td>
                <td>{st.section || '—'}</td>
                <td>{formatDualDate(st.enrollment_date, i18n.language)}</td>
                <td><span className="pill pill--success">{st.status}</span></td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}

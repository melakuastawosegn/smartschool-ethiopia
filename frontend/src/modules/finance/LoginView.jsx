import React, { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Shield, Lock, User, Eye, EyeOff, ArrowRight, BarChart3, Users, Globe } from 'lucide-react';
import { setAppLanguage } from '../../i18n';
import { authApi } from '../../api/financeApi';
import { setStoredToken } from '../../api/client';

const DEMO_ACCOUNTS = [
  { label: 'Admin', email: 'admin@school.edu.et' },
  { label: 'Principal', email: 'principal@school.edu.et' },
  { label: 'Registrar', email: 'registrar@school.edu.et' },
  { label: 'Accountant', email: 'accountant@school.edu.et' },
  { label: 'Cashier', email: 'cashier@school.edu.et' },
  { label: 'Director', email: 'director@school.edu.et' },
  { label: 'Auditor', email: 'auditor@school.edu.et' },
  { label: 'Nurse', email: 'nurse@school.edu.et' },
  { label: 'Teacher', email: 'teacher@school.edu.et' },
  { label: 'Parent', email: 'parent@school.edu.et' },
  { label: 'Student', email: 'student@school.edu.et' },
];

export default function LoginView({ schoolName, onAuthenticated }) {
  const { t, i18n } = useTranslation();
  const [email, setEmail] = useState('accountant@school.edu.et');
  const [password, setPassword] = useState('ChangeMe123!');
  const [showPwd, setShowPwd] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState('');

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');
    setSubmitting(true);
    try {
      const res = await authApi.login(email, password);
      if (res.data?.mfa_required) {
        setError('MFA verification is enabled for this account. Configure the MFA provider to proceed.');
        return;
      }
      setStoredToken(res.data.token);
      onAuthenticated(res.data.user);
    } catch (err) {
      if (err.status === 429) {
        setError(t('auth.accountLocked'));
      } else {
        setError(err.message || t('auth.invalidCredentials'));
      }
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="login-page">
      <div className="login-card">
        <div className="login-hero">
          <div className="login-hero__brand">
            <div className="login-hero__shield">
              <Shield size={24} strokeWidth={2} />
            </div>
            <div>
              <div style={{ fontWeight: 700, fontSize: 17, lineHeight: 1.2 }}>{t('app.title')}</div>
              <div style={{ fontSize: 12, color: 'var(--color-sage-green)' }}>{t('app.subtitle')}</div>
            </div>
          </div>

          <div style={{ marginTop: 26 }}>
            <h1 className="login-hero__title">{t('auth.welcome')}</h1>
            <p style={{ color: 'var(--color-text-inverse)', opacity: 0.85, fontSize: 13.5, maxWidth: 340 }}>
              {t('auth.signInSubtitle')}
            </p>

            <div className="login-hero__features">
              <div className="login-hero__feature">
                <span className="login-hero__ficon"><Users size={16} /></span>
                <div>
                  <div style={{ fontWeight: 600 }}>Role-Based Access</div>
                  <div style={{ color: 'var(--color-sage-green)', fontSize: 12 }}>Laravel Sanctum Bearer Auth + 14 roles</div>
                </div>
              </div>
              <div className="login-hero__feature">
                <span className="login-hero__ficon"><BarChart3 size={16} /></span>
                <div>
                  <div style={{ fontWeight: 600 }}>Eight Unified Modules</div>
                  <div style={{ color: 'var(--color-sage-green)', fontSize: 12 }}>Platform, Students, Academics, HR, Finance, Portals, Ops &amp; Tech</div>
                </div>
              </div>
              <div className="login-hero__feature">
                <span className="login-hero__ficon"><Shield size={16} /></span>
                <div>
                  <div style={{ fontWeight: 600 }}>Cross-System Audit Trail</div>
                  <div style={{ color: 'var(--color-sage-green)', fontSize: 12 }}>Append-only logs with automatic sensitive-field redaction</div>
                </div>
              </div>
            </div>
          </div>

          <div style={{ fontSize: 11.5, color: 'var(--color-sage-green)', marginTop: 28 }}>
            {schoolName}
          </div>
        </div>

        <div className="login-form-side">
          <div className="login-form-side__lang">
            <div style={{ display: 'flex', alignItems: 'center', gap: 5 }}>
              <Globe size={14} color="var(--color-text-secondary)" />
              <select
                className="select"
                style={{ height: 32, fontSize: 12 }}
                value={i18n.language}
                onChange={(e) => setAppLanguage(e.target.value)}
                aria-label={t('app.language')}
              >
                <option value="en">English</option>
                <option value="am">አማርኛ</option>
                <option value="om">Afaan Oromo</option>
              </select>
            </div>
          </div>

          <h2 style={{ fontSize: 28, fontWeight: 800, color: 'var(--color-deep-green)', marginBottom: 4 }}>
            {t('auth.signInHeading')}
          </h2>
          <p className="text-muted" style={{ marginBottom: 18 }}>{t('auth.signInSubtitle')}</p>

          {error && <div className="banner banner--danger" style={{ marginBottom: 14 }}>{error}</div>}

          <form className="stack-md" onSubmit={handleSubmit}>
            <label className="field">
              <span className="field__label">{t('auth.email')}</span>
              <div className="login-input-wrap">
                <User size={16} className="login-input-wrap__icon" />
                <input
                  className="input"
                  type="email"
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  placeholder={t('auth.emailPlaceholder')}
                  required
                />
              </div>
            </label>

            <label className="field">
              <span className="field__label">{t('auth.password')}</span>
              <div className="login-input-wrap">
                <Lock size={16} className="login-input-wrap__icon" />
                <input
                  className="input"
                  style={{ paddingRight: 40 }}
                  type={showPwd ? 'text' : 'password'}
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  placeholder={t('auth.passwordPlaceholder')}
                  required
                />
                <button
                  type="button"
                  onClick={() => setShowPwd(!showPwd)}
                  aria-label="Toggle password visibility"
                  style={{ position: 'absolute', right: 10, border: 'none', background: 'transparent', color: 'var(--color-text-muted)', cursor: 'pointer' }}
                >
                  {showPwd ? <EyeOff size={16} /> : <Eye size={16} />}
                </button>
              </div>
            </label>

            <div className="field">
              <span className="field__label">{t('auth.demoAccounts')}</span>
              <div className="login-role-chips">
                {DEMO_ACCOUNTS.map((acc) => (
                  <button
                    key={acc.email}
                    type="button"
                    className={`btn btn--sm ${email === acc.email ? 'btn--accent' : 'btn--secondary'}`}
                    onClick={() => setEmail(acc.email)}
                  >
                    {acc.label}
                  </button>
                ))}
              </div>
            </div>

            <button
              type="submit"
              disabled={submitting}
              className="btn btn--primary"
              style={{ height: 44, fontSize: 14, width: '100%' }}
            >
              {submitting ? t('auth.signingIn') : t('app.signIn')} <ArrowRight size={16} />
            </button>
          </form>
        </div>
      </div>
    </div>
  );
}

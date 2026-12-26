import React, { useState } from 'react';
import { Shield, Lock, User, Eye, EyeOff, ArrowRight, BarChart3, Users, Globe } from 'lucide-react';
import { ROLE_PROFILES } from '../../utils/rbac';

/**
 * Split-screen Sign In view matching the uploaded forest-emerald reference screens.
 */
export default function LoginView({ school, defaultRole, onSignIn }) {
  const [email, setEmail] = useState('accountant@wachemoschool.edu.et');
  const [password, setPassword] = useState('password123');
  const [showPwd, setShowPwd] = useState(false);
  const [selectedRole, setSelectedRole] = useState(defaultRole);
  const [lang, setLang] = useState('English');

  const handleSubmit = (e) => {
    e.preventDefault();
    onSignIn(selectedRole);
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
              <div style={{ fontWeight: 700, fontSize: 17, lineHeight: 1.2 }}>SmartSchool</div>
              <div style={{ fontSize: 12, color: 'var(--color-sage-green)' }}>Ethiopia SMIS &bull; Group 5</div>
            </div>
          </div>

          <div style={{ marginTop: 26 }}>
            <h1 className="login-hero__title">
              Welcome <span className="login-hero__accent">Back!</span>
            </h1>
            <p style={{ color: 'rgba(245, 245, 245, 0.82)', fontSize: 13.5, maxWidth: 340 }}>
              Sign in to manage school fees, invoices, receipts, budgets, and financial reports securely.
            </p>

            <div className="login-hero__features">
              <div className="login-hero__feature">
                <span className="login-hero__ficon"><Users size={16} /></span>
                <div>
                  <div style={{ fontWeight: 600 }}>Role-Based Access</div>
                  <div style={{ color: 'var(--color-sage-green)', fontSize: 12 }}>Cashier, Accountant, Director, Auditor &amp; Parent</div>
                </div>
              </div>
              <div className="login-hero__feature">
                <span className="login-hero__ficon"><BarChart3 size={16} /></span>
                <div>
                  <div style={{ fontWeight: 600 }}>Real-Time Financial Control</div>
                  <div style={{ color: 'var(--color-sage-green)', fontSize: 12 }}>80% warning &amp; 100% hard-limit budget guards</div>
                </div>
              </div>
              <div className="login-hero__feature">
                <span className="login-hero__ficon"><Shield size={16} /></span>
                <div>
                  <div style={{ fontWeight: 600 }}>Immutable Audit Trail</div>
                  <div style={{ color: 'var(--color-sage-green)', fontSize: 12 }}>Verified receipts &amp; append-only transaction logs</div>
                </div>
              </div>
            </div>
          </div>

          <div style={{ fontSize: 11.5, color: 'var(--color-sage-green)', marginTop: 28 }}>
            {school.name} &bull; {school.academicYear}
          </div>
        </div>

        <div className="login-form-side">
          <div className="login-form-side__lang">
            <div style={{ display: 'flex', alignItems: 'center', gap: 5 }}>
              <Globe size={14} color="var(--color-text-secondary)" />
              <select className="select" style={{ height: 32, fontSize: 12 }} value={lang} onChange={(e) => setLang(e.target.value)} aria-label="Language">
                <option>English</option>
                <option>አማርኛ</option>
                <option>Afaan Oromo</option>
              </select>
            </div>
          </div>

          <h2 style={{ fontSize: 28, fontWeight: 800, color: 'var(--color-deep-green)', marginBottom: 4 }}>Sign in</h2>
          <p className="text-muted" style={{ marginBottom: 22 }}>Enter your credentials to access the Finance module</p>

          <form className="stack-md" onSubmit={handleSubmit}>
            <label className="field">
              <span className="field__label">Email or Username</span>
              <div className="login-input-wrap">
                <User size={16} className="login-input-wrap__icon" />
                <input
                  className="input"
                  type="text"
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  placeholder="Enter email or username"
                  required
                />
              </div>
            </label>

            <label className="field">
              <span className="field__label">Password</span>
              <div className="login-input-wrap">
                <Lock size={16} className="login-input-wrap__icon" />
                <input
                  className="input"
                  style={{ paddingRight: 40 }}
                  type={showPwd ? 'text' : 'password'}
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  placeholder="Enter password"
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
              <span className="field__label">Demo Role (Quick Switch)</span>
              <div className="login-role-chips">
                {Object.entries(ROLE_PROFILES).map(([key, r]) => (
                  <button
                    key={key}
                    type="button"
                    className={`btn btn--sm ${selectedRole === key ? 'btn--accent' : 'btn--secondary'}`}
                    onClick={() => setSelectedRole(key)}
                  >
                    {r.label.split(' ')[0]}
                  </button>
                ))}
              </div>
            </div>

            <button type="submit" className="btn btn--primary" style={{ height: 44, fontSize: 14, width: '100%' }}>
              Sign in <ArrowRight size={16} />
            </button>
          </form>

          <p className="text-muted" style={{ textAlign: 'center', marginTop: 22 }}>
            Demo credentials pre-filled &bull; Powered by Laravel Sanctum
          </p>
        </div>
      </div>
    </div>
  );
}

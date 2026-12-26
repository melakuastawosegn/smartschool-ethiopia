import React from 'react';
import { useTranslation } from 'react-i18next';
import { Server, Database } from 'lucide-react';

/**
 * Clean module contract landing screen for groups whose full UI is delivered
 * independently under their own branch/folder.
 */
export default function ModuleOverviewView({ groupCode, titleKey, apiPrefix, dbPrefix }) {
  const { t } = useTranslation();

  return (
    <div className="card">
      <div className="card__header">
        <div>
          <h2 className="card__title">
            {groupCode} — {t(titleKey)}
          </h2>
          <p className="card__subtitle">{t('app.comingSoon')}</p>
        </div>
        <span className="pill pill--info">{groupCode}</span>
      </div>
      <div className="card__body stack-md">
        <div style={{ display: 'flex', gap: 'var(--space-4)', flexWrap: 'wrap' }}>
          <div className="kpi" style={{ minWidth: 220 }}>
            <div className="kpi__icon"><Server size={18} /></div>
            <div className="kpi__content">
              <div className="kpi__label">API Contract</div>
              <div className="kpi__value" style={{ fontSize: 14 }}>{apiPrefix}</div>
            </div>
          </div>
          <div className="kpi" style={{ minWidth: 220 }}>
            <div className="kpi__icon kpi__icon--accent"><Database size={18} /></div>
            <div className="kpi__content">
              <div className="kpi__label">Table Prefix</div>
              <div className="kpi__value" style={{ fontSize: 14 }}>{dbPrefix}*</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}

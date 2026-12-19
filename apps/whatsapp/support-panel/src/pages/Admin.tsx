import { tr } from '@/contexts/LanguageContext';
import React, { useState, lazy, Suspense } from 'react';
import { Button } from '@/components/ui/button';
import { useNavigate } from 'react-router-dom';
import { ArrowLeft, Home, Building2, Users, LayoutTemplate, MessageSquareText, Settings2, Bot, PhoneCall, Clock } from 'lucide-react';
import { useAuth } from '@/contexts/AuthContext';

const MaestroSetupTab = lazy(() => import('../components/admin/MaestroSetupTab'));
const DepartmentsTab = lazy(() => import('../components/admin/DepartmentsTab'));
const AgentsTab = lazy(() => import('../components/admin/AgentsTab'));
const TemplatesTab = lazy(() => import('../components/admin/TemplatesTab'));
const QuickRepliesTab = lazy(() => import('../components/admin/QuickRepliesTab'));
const AIBotTab = lazy(() => import('../components/admin/AIBotTab'));
const CallSettingsTab = lazy(() => import('../components/admin/CallSettingsTab'));

export default function Admin() {
  const { hasFeature } = useAuth();
  const hasVoiceAircall = hasFeature('OMNI_VOICE_AIRCALL');
  const [tab, setTab] = useState('maestro-setup');
  const navigate = useNavigate();

  const tabs = [
    { key: 'maestro-setup', label: 'Rental setup', icon: Clock, accent: 'from-amber-600 to-yellow-700' },
    { key: 'departments', label: 'Departments', icon: Building2, accent: 'from-cyan-500 to-blue-600' },
    { key: 'agents', label: 'Agents', icon: Users, accent: 'from-emerald-500 to-teal-600' },
    { key: 'templates', label: 'Templates', icon: LayoutTemplate, accent: 'from-violet-500 to-indigo-600' },
    { key: 'quick-replies', label: 'Quick Replies', icon: MessageSquareText, accent: 'from-amber-500 to-orange-600' },
    { key: 'ai-bot', label: 'AI Bot', icon: Bot, accent: 'from-sky-500 to-cyan-600' },
    ...(hasVoiceAircall
      ? [{ key: 'call-settings', label: 'Call Settings', icon: PhoneCall, accent: 'from-rose-500 to-orange-600' }]
      : []),
  ];

  return (
    <div className="min-h-screen bg-gradient-to-br from-stone-50 via-amber-50 to-stone-100 p-4 md:p-6">
      <div className="w-full">
        <div className="mb-4 flex items-center justify-between gap-3">
          <Button
            onClick={() => navigate('/inbox')}
            variant="outline"
            className="flex items-center gap-2 border-slate-300 bg-white/90 text-slate-700 hover:bg-white"
          >
            <ArrowLeft className="h-4 w-4" />
            {tr("Back to Dashboard")}
          </Button>

          <Button
            onClick={() => navigate('/inbox')}
            variant="ghost"
            size="sm"
            className="flex items-center gap-2 text-slate-700 hover:bg-white/70"
          >
            <Home className="h-4 w-4" />
            {tr("Home")}
          </Button>
        </div>

        <div className="grid min-h-[calc(100vh-7rem)] grid-cols-1 items-stretch gap-4 lg:grid-cols-[280px_minmax(0,1fr)]">
          <aside className="h-full rounded-2xl border border-white/60 bg-white/75 p-4 shadow-sm backdrop-blur">
            <div className="mb-4 rounded-xl bg-gradient-to-r from-slate-900 to-blue-900 p-4 text-white">
              <p className="text-xs uppercase tracking-wide text-blue-200">{tr("Admin Panel")}</p>
              <h1 className="mt-1 text-xl font-semibold">{tr("Workspace Controls")}</h1>
              <p className="mt-1 text-xs text-blue-100">{tr("Manage departments, teams, templates and quick replies.")}</p>
            </div>

            <nav className="space-y-2">
              {tabs.map((item) => {
                const Icon = item.icon;
                const active = tab === item.key;
                return (
                  <button
                    key={item.key}
                    onClick={() => setTab(item.key)}
                    className={`w-full rounded-xl px-3 py-2.5 text-left transition-all ${
                      active
                        ? `bg-gradient-to-r ${item.accent} text-white shadow-md`
                        : 'bg-white text-slate-700 hover:bg-slate-50 border border-slate-200'
                    }`}
                  >
                    <span className="flex items-center gap-2 text-sm font-medium">
                      <Icon className="h-4 w-4" />
                      {tr(item.label)}
                    </span>
                  </button>
                );
              })}
            </nav>
          </aside>

          <section className="min-h-[calc(100vh-7rem)] rounded-2xl border border-white/60 bg-white/85 p-3 shadow-sm backdrop-blur md:p-5">
            <div className="mb-4 flex items-center justify-between rounded-xl bg-gradient-to-r from-white to-blue-50 px-4 py-3 border border-blue-100">
              <div>
                <p className="text-xs uppercase tracking-wide text-slate-500">{tr("Current Section")}</p>
                <h2 className="text-lg font-semibold text-slate-900">
                  {tr(tabs.find((t) => t.key === tab)?.label || '')}
                </h2>
              </div>
              <Settings2 className="h-5 w-5 text-slate-500" />
            </div>

            <Suspense fallback={<div className="flex justify-center p-8 text-slate-600">{tr("Loading...")}</div>}>
              {tab === 'maestro-setup' && <MaestroSetupTab />}
              {tab === 'departments' && <DepartmentsTab />}
              {tab === 'agents' && <AgentsTab />}
              {tab === 'templates' && <TemplatesTab />}
              {tab === 'quick-replies' && <QuickRepliesTab />}
              {tab === 'ai-bot' && <AIBotTab />}
              {tab === 'call-settings' && hasVoiceAircall && <CallSettingsTab />}
            </Suspense>
          </section>
        </div>
      </div>
    </div>
  );
}

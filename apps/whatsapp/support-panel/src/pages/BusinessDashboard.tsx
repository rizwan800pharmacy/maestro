import { tr } from '@/contexts/LanguageContext';
import React from 'react';
import { Link } from 'react-router-dom';
import {
  BarChart3,
  CalendarDays,
  CreditCard,
  Inbox,
  LayoutDashboard,
  ListChecks,
  MessageSquare,
  Settings,
  Users,
  UserRound,
  Workflow,
} from 'lucide-react';
import { TopNavBar } from '@/components/chat/TopNavBar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useAuth } from '@/contexts/AuthContext';
import { useFeatures } from '@/contexts/FeatureContext';

const quickLinks = [
  { label: 'Contacts / Families', description: 'Guardian accounts, phones, family profile.', href: '/crm/contacts', icon: Users, feature: 'CRM_CONTACTS' },
  { label: 'CRM Workspace', description: 'Tabular business queues and conversions.', href: '/crm', icon: LayoutDashboard, feature: 'CRM_CONTACTS' },
  { label: 'Students', description: 'Student directory and course context.', href: '/crm/contacts', icon: UserRound, feature: 'CRM_CONTACTS', badge: 'via families' },
  { label: 'Pipeline', description: 'Lead conversion and sales movement.', href: '/crm/pipeline', icon: Workflow, feature: 'CRM_PIPELINE' },
  { label: 'Activities', description: 'Follow-ups and pending work.', href: '/crm/activities', icon: ListChecks, feature: 'CRM_ACTIVITIES' },
  { label: 'WhatsApp Inbox', description: 'Live conversations and replies.', href: '/inbox', icon: MessageSquare, feature: 'PANEL_INBOX' },
  { label: 'Reports', description: 'Analytics and business summaries.', href: '/analytics', icon: BarChart3, feature: 'CRM_REPORTS' },
  { label: 'Admin Setup', description: 'Catalog, schedules, payments, users.', href: '/admin', icon: Settings, feature: 'PANEL_TEMPLATES', adminOnly: true },
];

const sections = [
  {
    title: 'Today',
    cards: [
      { label: 'New leads', value: '0', hint: 'Live summary API in next phase' },
      { label: 'Follow-ups due', value: '0', hint: 'Open activities due today' },
      { label: 'Classes today', value: '0', hint: 'Calendar/session count' },
      { label: 'WhatsApp unread', value: '0', hint: 'Inbox communication queue' },
    ],
  },
  {
    title: 'Sales & Conversions',
    cards: [
      { label: 'Open pipeline', value: 'AED 0', hint: 'Open sales value' },
      { label: 'Quotes sent', value: '0', hint: 'Awaiting customer decision' },
      { label: 'Won this month', value: '0', hint: 'Confirmed conversions' },
      { label: 'Pending bookings', value: '0', hint: 'Needs class assignment' },
    ],
  },
  {
    title: 'Accounts',
    cards: [
      { label: 'Pending invoices', value: '0', hint: 'Payment link / invoice queue' },
      { label: 'Overdues', value: '0', hint: 'Payments past due date' },
      { label: 'Paid today', value: 'AED 0', hint: 'Received payments' },
      { label: 'Partial payments', value: '0', hint: 'Needs accounts follow-up' },
    ],
  },
];

const BusinessDashboard = () => {
  const { user, tenantName } = useAuth();
  const { hasFeature } = useFeatures();
  const isPrivilegedUser =
    user?.is_admin === true || user?.is_admin === 1 || user?.is_admin === '1' ||
    user?.is_super_admin === true || user?.is_super_admin === 1 || user?.is_super_admin === '1';

  const visibleLinks = quickLinks.filter((item) => {
    if (item.adminOnly && !isPrivilegedUser) return false;
    return !item.feature || hasFeature(item.feature);
  });

  return (
    <div className="min-h-screen bg-[radial-gradient(circle_at_top_left,#e0f2fe_0,#f8fafc_32%,#ffffff_68%)] text-slate-950">
      <TopNavBar />

      <main className="mx-auto flex w-full max-w-7xl flex-col gap-6 px-4 py-6 md:px-8">
        <section className="overflow-hidden rounded-3xl border border-slate-200 bg-white/85 shadow-sm backdrop-blur">
          <div className="grid gap-6 p-5 md:grid-cols-[1.35fr_0.65fr] md:p-8">
            <div>
              <Badge className="mb-4 bg-cyan-100 text-cyan-800 hover:bg-cyan-100">CRM-first workspace</Badge>
              <h1 className="text-3xl font-bold tracking-tight text-slate-950 md:text-4xl">
                AFA Business Dashboard
              </h1>
              <p className="mt-3 max-w-2xl text-sm leading-6 text-slate-600">
                Manage families, students, leads, bookings, payments, and WhatsApp conversations from one business workspace.
                The inbox is now a module, while CRM operations become the landing view.
              </p>
              <div className="mt-5 flex flex-wrap gap-2">
                <Button asChild>
                  <Link to="/crm">
                    <Users className="mr-2 h-4 w-4" />
                    Open CRM View
                  </Link>
                </Button>
                <Button asChild variant="outline">
                  <Link to="/inbox">
                    <Inbox className="mr-2 h-4 w-4" />
                    {tr("WhatsApp Inbox")}
                  </Link>
                </Button>
              </div>
            </div>

            <div className="rounded-2xl border border-slate-200 bg-slate-950 p-5 text-white">
              <div className="flex items-center gap-3">
                <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-cyan-400 text-slate-950">
                  <LayoutDashboard className="h-5 w-5" />
                </div>
                <div>
                  <div className="text-sm font-semibold">{tenantName || 'AFA Workspace'}</div>
                  <div className="text-xs text-slate-300">{user?.name || 'Team'} daily command center</div>
                </div>
              </div>
              <div className="mt-5 grid grid-cols-2 gap-3 text-xs">
                <div className="rounded-xl bg-white/10 p-3">
                  <div className="text-slate-300">Primary</div>
                  <div className="mt-1 font-semibold">CRM + Operations</div>
                </div>
                <div className="rounded-xl bg-white/10 p-3">
                  <div className="text-slate-300">{tr("Channel")}</div>
                  <div className="mt-1 font-semibold">{tr("WhatsApp Inbox")}</div>
                </div>
              </div>
            </div>
          </div>
        </section>

        <section className="grid gap-4 md:grid-cols-3">
          {sections.map((section) => (
            <div key={section.title} className="rounded-2xl border border-slate-200 bg-white/90 p-4 shadow-sm">
              <h2 className="mb-3 text-sm font-semibold text-slate-900">{section.title}</h2>
              <div className="space-y-3">
                {section.cards.map((card) => (
                  <div key={card.label} className="rounded-xl border border-slate-100 bg-slate-50 p-3">
                    <div className="flex items-start justify-between gap-3">
                      <div>
                        <div className="text-xs font-medium text-slate-500">{card.label}</div>
                        <div className="mt-1 text-xl font-bold text-slate-950">{card.value}</div>
                      </div>
                      <CalendarDays className="h-4 w-4 text-cyan-600" />
                    </div>
                    <div className="mt-2 text-[11px] text-slate-500">{card.hint}</div>
                  </div>
                ))}
              </div>
            </div>
          ))}
        </section>

        <section className="rounded-2xl border border-slate-200 bg-white/90 p-4 shadow-sm">
          <div className="mb-4 flex items-center justify-between gap-3">
            <div>
              <h2 className="text-sm font-semibold text-slate-900">Business Modules</h2>
              <p className="text-xs text-slate-500">Start work from CRM objects first, then use WhatsApp when communication is needed.</p>
            </div>
            <CreditCard className="h-5 w-5 text-cyan-600" />
          </div>
          <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            {visibleLinks.map((item) => {
              const Icon = item.icon;
              return (
                <Link
                  key={item.label}
                  to={item.href}
                  className="group rounded-2xl border border-slate-200 bg-white p-4 transition hover:-translate-y-0.5 hover:border-cyan-300 hover:shadow-md"
                >
                  <div className="flex items-start justify-between gap-3">
                    <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-cyan-50 text-cyan-700 group-hover:bg-cyan-100">
                      <Icon className="h-5 w-5" />
                    </div>
                    {item.badge && <Badge variant="outline" className="text-[10px]">{item.badge}</Badge>}
                  </div>
                  <div className="mt-4 text-sm font-semibold text-slate-950">{item.label}</div>
                  <div className="mt-1 text-xs leading-5 text-slate-500">{item.description}</div>
                </Link>
              );
            })}
          </div>
        </section>
      </main>
    </div>
  );
};

export default BusinessDashboard;

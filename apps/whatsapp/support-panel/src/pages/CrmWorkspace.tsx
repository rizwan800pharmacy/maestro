import React, { useEffect, useMemo, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  ArrowLeft,
  BarChart3,
  CalendarCheck,
  CheckSquare,
  CreditCard,
  Home,
  Inbox,
  LayoutDashboard,
  ListFilter,
  MessageSquare,
  MoreHorizontal,
  Plus,
  RefreshCw,
  Search,
  UserRound,
  Users,
  Workflow,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { api } from '@/services/http';
import { adminApi } from '@/services/adminApi';

type CrmModule = 'deals' | 'leads' | 'families' | 'students' | 'bookings' | 'payments' | 'tasks';

type CrmColumn = {
  key: string;
  label: string;
  align?: 'left' | 'right' | 'center';
};

type CrmRow = {
  id: string;
  cells: Record<string, React.ReactNode>;
  searchable: string;
  status?: string;
};

const extractRows = (payload: any) => {
  if (Array.isArray(payload)) return payload;
  if (Array.isArray(payload?.data)) return payload.data;
  if (Array.isArray(payload?.data?.data)) return payload.data.data;
  return [];
};

const statusClass = (status?: string) => {
  const normalized = String(status || '').toLowerCase();
  if (['paid', 'won', 'completed', 'confirmed', 'closed_won'].includes(normalized)) {
    return 'bg-emerald-100 text-emerald-700 border-emerald-200';
  }
  if (['pending', 'partial', 'open', 'quoted', 'new', 'qualification', 'proposal'].includes(normalized)) {
    return 'bg-amber-100 text-amber-700 border-amber-200';
  }
  if (['failed', 'lost', 'cancelled', 'overdue', 'closed_lost'].includes(normalized)) {
    return 'bg-red-100 text-red-700 border-red-200';
  }
  return 'bg-slate-100 text-slate-700 border-slate-200';
};

const money = (amount: any, currency = 'AED') => {
  const value = Number(amount || 0);
  return `${currency || 'AED'} ${value.toLocaleString(undefined, { maximumFractionDigits: 0 })}`;
};

const dateText = (value: any) => {
  if (!value) return '-';
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return String(value);
  return date.toLocaleDateString(undefined, { day: '2-digit', month: 'short', year: 'numeric' });
};

const timeText = (value: any) => {
  if (!value) return '-';
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return String(value);
  return date.toLocaleString(undefined, {
    day: '2-digit',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
  });
};

const nameOf = (...values: any[]) => values.filter(Boolean).map((value) => String(value).trim()).filter(Boolean).join(' ') || '-';

const textOf = (value: any): string => {
  if (value === null || value === undefined || value === '') return '-';
  if (React.isValidElement(value)) return '';
  if (Array.isArray(value)) return value.map(textOf).filter((item) => item && item !== '-').join(', ') || '-';
  if (typeof value === 'object') {
    return value.name
      || value.title
      || value.label
      || value.display_name
      || value.phone_e164
      || value.wa_id
      || '-';
  }
  return String(value);
};

const renderCell = (value: React.ReactNode) => {
  if (React.isValidElement(value)) return value;
  if (typeof value === 'object') return textOf(value);
  return value ?? '-';
};

const searchText = (row: Record<string, React.ReactNode>) => Object.values(row).map(textOf).join(' ');

const sourceMeta = (value: any) => {
  const label = textOf(value);
  const raw = `${label} ${value?.type || ''} ${value?.slug || ''}`.toLowerCase();

  if (raw.includes('google') || raw.includes('gclid')) {
    return { label: label === '-' ? 'Google' : label, icon: 'G', className: 'bg-white text-slate-700 border-slate-200', iconClassName: 'bg-[#4285f4] text-white' };
  }
  if (raw.includes('facebook') || raw === 'fb' || raw.includes('meta')) {
    return { label: label === '-' ? 'Facebook' : label, icon: 'f', className: 'bg-blue-50 text-blue-700 border-blue-200', iconClassName: 'bg-[#1877f2] text-white' };
  }
  if (raw.includes('instagram') || raw.includes('ig')) {
    return { label: label === '-' ? 'Instagram' : label, icon: 'I', className: 'bg-pink-50 text-pink-700 border-pink-200', iconClassName: 'bg-gradient-to-br from-yellow-400 via-pink-500 to-purple-600 text-white' };
  }
  if (raw.includes('whatsapp') || raw.includes('wa.me')) {
    return { label: label === '-' ? 'WhatsApp' : label, icon: 'W', className: 'bg-emerald-50 text-emerald-700 border-emerald-200', iconClassName: 'bg-[#25d366] text-white' };
  }
  if (raw.includes('website') || raw.includes('web') || raw.includes('utm')) {
    return { label: label === '-' ? 'Website' : label, icon: 'Web', className: 'bg-cyan-50 text-cyan-700 border-cyan-200', iconClassName: 'bg-cyan-600 text-white' };
  }
  if (raw.includes('tiktok')) {
    return { label: label === '-' ? 'TikTok' : label, icon: 'T', className: 'bg-slate-50 text-slate-800 border-slate-200', iconClassName: 'bg-slate-950 text-white' };
  }

  return { label, icon: '-', className: 'bg-slate-50 text-slate-700 border-slate-200', iconClassName: 'bg-slate-500 text-white' };
};

const SourceBadge = ({ value }: { value: any }) => {
  const meta = sourceMeta(value);
  if (!meta.label || meta.label === '-') return <span>-</span>;

  return (
    <span className={`inline-flex items-center gap-1.5 rounded-full border px-2 py-1 text-xs font-medium ${meta.className}`}>
      <span className={`flex h-4 w-4 items-center justify-center rounded-full text-[10px] font-bold leading-none ${meta.iconClassName}`}>
        {meta.icon}
      </span>
      <span className="max-w-[120px] truncate">{meta.label}</span>
    </span>
  );
};

const studentName = (record: any) => (
  record?.student?.display_name
  || record?.student?.name
  || record?.student_name
  || record?.academy_student?.display_name
  || '-'
);

const familyName = (record: any) => (
  record?.contact?.display_name
  || nameOf(record?.contact?.name, record?.contact?.lastname)
  || record?.guardian_name
  || record?.account_name
  || '-'
);

const CrmWorkspace = () => {
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [activeModule, setActiveModule] = useState<CrmModule>('deals');
  const [contacts, setContacts] = useState<any[]>([]);
  const [leads, setLeads] = useState<any[]>([]);
  const [activities, setActivities] = useState<any[]>([]);
  const [sales, setSales] = useState<any[]>([]);
  const [bookings, setBookings] = useState<any[]>([]);
  const [payments, setPayments] = useState<any[]>([]);

  useEffect(() => {
    const run = async () => {
      setLoading(true);
      try {
        const [contactsResponse, leadsResponse, activitiesResponse, salesResponse, bookingsResponse, paymentsResponse] = await Promise.allSettled([
          api.listContacts(),
          api.listLeads({ per_page: 100 }),
          api.listActivities({ per_page: 100 }),
          adminApi.listSales(),
          adminApi.listBookings(),
          adminApi.listPayments(),
        ]);

        if (contactsResponse.status === 'fulfilled') setContacts(extractRows(contactsResponse.value));
        if (leadsResponse.status === 'fulfilled') setLeads(extractRows(leadsResponse.value));
        if (activitiesResponse.status === 'fulfilled') setActivities(extractRows(activitiesResponse.value));
        if (salesResponse.status === 'fulfilled') setSales(extractRows(salesResponse.value));
        if (bookingsResponse.status === 'fulfilled') setBookings(extractRows(bookingsResponse.value));
        if (paymentsResponse.status === 'fulfilled') setPayments(extractRows(paymentsResponse.value));
      } finally {
        setLoading(false);
      }
    };
    run();
  }, []);

  const bookingsByContact = useMemo(() => {
    const map = new Map<string, any[]>();
    bookings.forEach((booking) => {
      const id = String(booking.contact_id || booking.contact?.id || '');
      if (!id) return;
      map.set(id, [...(map.get(id) || []), booking]);
    });
    return map;
  }, [bookings]);

  const studentRows = useMemo(() => {
    const map = new Map<string, any>();
    bookings.forEach((booking) => {
      const key = String(booking.student_id || booking.student?.id || booking.student_name || `booking-${booking.id}`);
      if (!map.has(key)) {
        map.set(key, {
          id: key,
          student: studentName(booking),
          family: familyName(booking),
          phone: booking.contact?.phone_e164 || booking.contact?.wa_id || '-',
          course: booking.course?.title || booking.package?.course?.title || booking.class_session?.course?.title || '-',
          package: booking.package?.name || booking.plan?.name || '-',
          nextClass: booking.class_session?.starts_at || booking.session_date || booking.created_at,
          paymentStatus: booking.payment_status || booking.status || 'pending',
        });
      }
    });
    return Array.from(map.values());
  }, [bookings]);

  const columnsByModule: Record<CrmModule, CrmColumn[]> = {
    deals: [
      { key: 'name', label: 'Deal Name' },
      { key: 'amount', label: 'Amount', align: 'right' },
      { key: 'stage', label: 'Stage' },
      { key: 'account', label: 'Account / Family' },
      { key: 'student', label: 'Student' },
      { key: 'owner', label: 'Deal Owner' },
      { key: 'expected', label: 'Expected Revenue', align: 'right' },
      { key: 'status', label: 'Status' },
    ],
    leads: [
      { key: 'title', label: 'Lead Name' },
      { key: 'source', label: 'Source' },
      { key: 'stage', label: 'Stage' },
      { key: 'family', label: 'Family / Phone' },
      { key: 'owner', label: 'Owner' },
      { key: 'expected', label: 'Expected Close' },
      { key: 'status', label: 'Status' },
    ],
    families: [
      { key: 'family', label: 'Family / Guardian' },
      { key: 'phone', label: 'Phone' },
      { key: 'students', label: 'Students' },
      { key: 'source', label: 'Lead Source' },
      { key: 'outstanding', label: 'Outstanding', align: 'right' },
      { key: 'nextActivity', label: 'Next Activity' },
      { key: 'status', label: 'Status' },
    ],
    students: [
      { key: 'student', label: 'Student' },
      { key: 'family', label: 'Family / Guardian' },
      { key: 'phone', label: 'Phone' },
      { key: 'course', label: 'Course' },
      { key: 'package', label: 'Package / Plan' },
      { key: 'nextClass', label: 'Next Class' },
      { key: 'paymentStatus', label: 'Payment' },
    ],
    bookings: [
      { key: 'class', label: 'Class / Event' },
      { key: 'student', label: 'Student' },
      { key: 'family', label: 'Family / Guardian' },
      { key: 'schedule', label: 'Schedule' },
      { key: 'location', label: 'Venue / Emirate' },
      { key: 'staff', label: 'Staff' },
      { key: 'payment', label: 'Payment' },
    ],
    payments: [
      { key: 'reference', label: 'Invoice / Payment Ref' },
      { key: 'student', label: 'Student' },
      { key: 'family', label: 'Family / Guardian' },
      { key: 'amount', label: 'Amount', align: 'right' },
      { key: 'due', label: 'Due Date' },
      { key: 'method', label: 'Method' },
      { key: 'status', label: 'Status' },
    ],
    tasks: [
      { key: 'title', label: 'Task / Activity' },
      { key: 'type', label: 'Type' },
      { key: 'related', label: 'Related Record' },
      { key: 'due', label: 'Due' },
      { key: 'owner', label: 'Owner' },
      { key: 'status', label: 'Status' },
    ],
  };

  const rowsByModule = useMemo<Record<CrmModule, CrmRow[]>>(() => {
    const dealRows = sales.map((sale) => {
      const amount = money(sale.final_amount || sale.amount || sale.total_amount, sale.currency || 'AED');
      const row = {
        name: sale.deal_name || sale.package?.name || sale.course?.title || `Deal #${sale.id}`,
        amount,
        stage: <Badge className={statusClass(sale.stage || sale.status)}>{sale.stage || sale.status || 'Open'}</Badge>,
        account: familyName(sale),
        student: studentName(sale),
        owner: sale.salesperson?.name || sale.owner?.name || '-',
        expected: amount,
        status: <Badge className={statusClass(sale.status)}>{sale.status || 'open'}</Badge>,
      };
      return { id: `deal-${sale.id}`, cells: row, searchable: searchText(row), status: sale.status };
    });

    const leadRows = leads.map((lead) => {
      const source = textOf(lead.source) !== '-' ? lead.source : lead.utm_source || '-';
      const row = {
        title: lead.title || `Lead #${lead.id}`,
        source: <SourceBadge value={source} />,
        stage: lead.stage?.name || lead.stage_name || lead.pipeline_stage || '-',
        family: lead.contact?.phone_e164 || lead.phone || familyName(lead),
        owner: lead.assigned_user?.name || lead.owner?.name || '-',
        expected: dateText(lead.expected_close_date || lead.next_follow_up_at),
        status: <Badge className={statusClass(lead.status)}>{lead.status || 'open'}</Badge>,
      };
      return { id: `lead-${lead.id}`, cells: row, searchable: searchText(row), status: lead.status };
    });

    const familyRows = contacts.map((contact) => {
      const contactBookings = bookingsByContact.get(String(contact.id)) || [];
      const studentNames = Array.from(new Set(contactBookings.map(studentName).filter((value) => value !== '-')));
      const contactPayments = payments.filter((payment) => String(payment.contact_id || payment.contact?.id || payment.sale?.contact_id || '') === String(contact.id));
      const outstanding = contactPayments
        .filter((payment) => ['pending', 'partial', 'overdue'].includes(String(payment.status || '').toLowerCase()))
        .reduce((sum, payment) => sum + Number(payment.amount || payment.balance_amount || 0), 0);
      const row = {
        family: nameOf(contact.name, contact.lastname) || contact.display_name || `Contact #${contact.id}`,
        phone: contact.phone_e164 || contact.wa_id || '-',
        students: studentNames.length ? studentNames.join(', ') : '-',
        source: <SourceBadge value={contact.source || contact.utm_source || '-'} />,
        outstanding: outstanding ? money(outstanding, 'AED') : 'AED 0',
        nextActivity: timeText(contact.next_activity_at || contact.last_message_at || contact.updated_at),
        status: <Badge className={statusClass(contact.status || 'active')}>{contact.status || 'active'}</Badge>,
      };
      return { id: `family-${contact.id}`, cells: row, searchable: searchText(row), status: contact.status };
    });

    const studentCrmRows = studentRows.map((student) => {
      const row = {
        student: student.student,
        family: student.family,
        phone: student.phone,
        course: student.course,
        package: student.package,
        nextClass: timeText(student.nextClass),
        paymentStatus: <Badge className={statusClass(student.paymentStatus)}>{student.paymentStatus}</Badge>,
      };
      return { id: `student-${student.id}`, cells: row, searchable: searchText(row), status: student.paymentStatus };
    });

    const bookingRows = bookings.map((booking) => {
      const classSession = booking.class_session || booking.classSession || {};
      const row = {
        class: classSession.class_title || booking.class_title || booking.package?.name || `Booking #${booking.id}`,
        student: studentName(booking),
        family: familyName(booking),
        schedule: timeText(classSession.starts_at || booking.starts_at || booking.session_date),
        location: classSession.location || classSession.venue_name || booking.location || booking.venue || '-',
        staff: booking.assigned_user?.name || booking.staff_name || classSession.staff_name || '-',
        payment: <Badge className={statusClass(booking.payment_status || booking.status)}>{booking.payment_status || booking.status || 'pending'}</Badge>,
      };
      return { id: `booking-${booking.id}`, cells: row, searchable: searchText(row), status: booking.payment_status || booking.status };
    });

    const paymentRows = payments.map((payment) => {
      const row = {
        reference: payment.reference_no || payment.invoice_no || `PAY-${payment.id}`,
        student: studentName(payment.sale || payment),
        family: familyName(payment.sale || payment),
        amount: money(payment.amount || payment.total_amount, payment.currency || 'AED'),
        due: dateText(payment.due_date || payment.paid_at || payment.created_at),
        method: payment.method || payment.payment_method || 'SDK pending',
        status: <Badge className={statusClass(payment.status)}>{payment.status || 'pending'}</Badge>,
      };
      return { id: `payment-${payment.id}`, cells: row, searchable: searchText(row), status: payment.status };
    });

    const taskRows = activities.map((activity) => {
      const row = {
        title: activity.title || `Activity #${activity.id}`,
        type: activity.type || activity.activity_type || 'follow-up',
        related: activity.contact?.phone_e164 || activity.lead?.title || activity.related_name || '-',
        due: timeText(activity.due_at || activity.scheduled_at),
        owner: activity.assigned_user?.name || activity.owner?.name || '-',
        status: <Badge className={statusClass(activity.status)}>{activity.status || 'open'}</Badge>,
      };
      return { id: `task-${activity.id}`, cells: row, searchable: searchText(row), status: activity.status };
    });

    return {
      deals: dealRows,
      leads: leadRows,
      families: familyRows,
      students: studentCrmRows,
      bookings: bookingRows,
      payments: paymentRows,
      tasks: taskRows,
    };
  }, [activities, bookings, bookingsByContact, contacts, leads, payments, sales, studentRows]);

  const moduleItems = [
    { key: 'dashboard', label: 'Home', icon: Home, count: null, to: '/dashboard' },
    { key: 'leads', label: 'Leads', icon: Workflow, count: rowsByModule.leads.length },
    { key: 'families', label: 'Families', icon: Users, count: rowsByModule.families.length },
    { key: 'students', label: 'Students', icon: UserRound, count: rowsByModule.students.length },
    { key: 'deals', label: 'Deals', icon: BarChart3, count: rowsByModule.deals.length },
    { key: 'tasks', label: 'Tasks', icon: CheckSquare, count: rowsByModule.tasks.length },
    { key: 'bookings', label: 'Classes / Events', icon: CalendarCheck, count: rowsByModule.bookings.length },
    { key: 'payments', label: 'Payments', icon: CreditCard, count: rowsByModule.payments.length },
    { key: 'inbox', label: 'WhatsApp Inbox', icon: MessageSquare, count: null, to: '/inbox' },
  ];

  const visibleRows = useMemo(() => {
    const q = search.trim().toLowerCase();
    const rows = rowsByModule[activeModule] || [];
    if (!q) return rows;
    return rows.filter((row) => row.searchable.toLowerCase().includes(q));
  }, [activeModule, rowsByModule, search]);

  const activeLabel = moduleItems.find((item) => item.key === activeModule)?.label || 'CRM';
  const createLabel = activeModule === 'deals' ? 'Create Deal' : `Create ${activeLabel.replace('Classes / Events', 'Class')}`;

  return (
    <div className="min-h-screen bg-[#eef6f4] text-slate-900">
      <div className="flex min-h-screen">
        <aside className="hidden w-64 shrink-0 border-r border-slate-200 bg-white/95 px-3 py-4 shadow-sm lg:block">
          <div className="mb-5 flex items-center gap-2 px-2">
            <div className="flex h-9 w-9 items-center justify-center rounded-xl bg-cyan-600 text-white">
              <LayoutDashboard className="h-5 w-5" />
            </div>
            <div>
              <div className="text-sm font-bold text-slate-950">AFA CRM</div>
              <div className="text-xs text-slate-500">Sales and operations</div>
            </div>
          </div>

          <nav className="space-y-1">
            {moduleItems.map((item) => {
              const Icon = item.icon;
              const active = item.key === activeModule;
              if (item.to) {
                return (
                  <Link
                    key={item.key}
                    to={item.to}
                    className="flex items-center justify-between rounded-xl px-3 py-2 text-sm text-slate-600 hover:bg-slate-100"
                  >
                    <span className="flex items-center gap-2">
                      <Icon className="h-4 w-4" />
                      {item.label}
                    </span>
                  </Link>
                );
              }

              return (
                <button
                  key={item.key}
                  type="button"
                  onClick={() => setActiveModule(item.key as CrmModule)}
                  className={`flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-sm transition ${
                    active ? 'bg-cyan-50 font-semibold text-cyan-800 ring-1 ring-cyan-100' : 'text-slate-600 hover:bg-slate-100'
                  }`}
                >
                  <span className="flex items-center gap-2">
                    <Icon className="h-4 w-4" />
                    {item.label}
                  </span>
                  {item.count !== null && <span className="text-xs text-slate-400">{item.count}</span>}
                </button>
              );
            })}
          </nav>
        </aside>

        <main className="min-w-0 flex-1 p-3 md:p-5">
          <div className="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
              <div className="flex items-center gap-3">
                <Link to="/dashboard">
                  <Button variant="outline" size="sm" className="bg-white">
                    <ArrowLeft className="mr-2 h-4 w-4" />
                    Dashboard
                  </Button>
                </Link>
                <div>
                  <h1 className="text-lg font-bold text-slate-950">{activeLabel}</h1>
                  <div className="text-xs text-slate-500">CRM list view for sales, students, classes, invoices and follow-ups.</div>
                </div>
              </div>
              <div className="flex items-center gap-2">
                <div className="relative hidden sm:block">
                  <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                  <input
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    placeholder="Search records"
                    className="w-64 rounded-lg border border-slate-200 bg-slate-50 py-2 pl-9 pr-3 text-sm outline-none focus:border-cyan-400 focus:bg-white"
                  />
                </div>
                <Button size="sm" className="bg-cyan-700 hover:bg-cyan-800">
                  <Plus className="mr-2 h-4 w-4" />
                  {createLabel}
                </Button>
                <Button variant="outline" size="icon" className="bg-white">
                  <MoreHorizontal className="h-4 w-4" />
                </Button>
              </div>
            </div>

            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-2">
              <div className="flex flex-wrap items-center gap-2 text-xs">
                {['All Records', 'Closing This Month', 'My Records'].map((tab, index) => (
                  <button
                    key={tab}
                    type="button"
                    className={`rounded-full px-3 py-1.5 ${
                      index === 0 ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                    }`}
                  >
                    {tab}
                  </button>
                ))}
              </div>
              <div className="flex items-center gap-2 text-xs text-slate-500">
                <ListFilter className="h-4 w-4" />
                <span>{visibleRows.length} records</span>
                <RefreshCw className={`h-4 w-4 ${loading ? 'animate-spin' : ''}`} />
              </div>
            </div>

            <div className="block border-b border-slate-100 px-4 py-3 sm:hidden">
              <div className="relative">
                <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input
                  value={search}
                  onChange={(event) => setSearch(event.target.value)}
                  placeholder="Search records"
                  className="w-full rounded-lg border border-slate-200 bg-slate-50 py-2 pl-9 pr-3 text-sm outline-none focus:border-cyan-400 focus:bg-white"
                />
              </div>
            </div>

            <div className="overflow-x-auto">
              <table className="min-w-[1060px] w-full border-collapse text-sm">
                <thead>
                  <tr className="border-b border-slate-200 bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <th className="w-10 px-4 py-3">
                      <input type="checkbox" className="rounded border-slate-300" aria-label="Select all records" />
                    </th>
                    {columnsByModule[activeModule].map((column) => (
                      <th
                        key={column.key}
                        className={`px-3 py-3 ${column.align === 'right' ? 'text-right' : column.align === 'center' ? 'text-center' : 'text-left'}`}
                      >
                        {column.label}
                      </th>
                    ))}
                    <th className="w-10 px-3 py-3" />
                  </tr>
                </thead>
                <tbody>
                  {loading ? (
                    <tr>
                      <td colSpan={columnsByModule[activeModule].length + 2} className="px-4 py-10 text-center text-slate-500">
                        Loading CRM records...
                      </td>
                    </tr>
                  ) : visibleRows.length === 0 ? (
                    <tr>
                      <td colSpan={columnsByModule[activeModule].length + 2} className="px-4 py-10 text-center text-slate-500">
                        No records found for this CRM module.
                      </td>
                    </tr>
                  ) : visibleRows.map((row) => (
                    <tr key={row.id} className="border-b border-slate-100 hover:bg-cyan-50/40">
                      <td className="px-4 py-3">
                        <input type="checkbox" className="rounded border-slate-300" aria-label={`Select ${row.id}`} />
                      </td>
                      {columnsByModule[activeModule].map((column) => (
                        <td
                          key={`${row.id}-${column.key}`}
                          className={`max-w-[240px] truncate px-3 py-3 text-slate-700 ${column.align === 'right' ? 'text-right' : column.align === 'center' ? 'text-center' : ''}`}
                        >
                          {renderCell(row.cells[column.key])}
                        </td>
                      ))}
                      <td className="px-3 py-3 text-right">
                        <MoreHorizontal className="h-4 w-4 text-slate-400" />
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>

            <div className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-4 py-3 text-xs text-slate-500">
              <span>
                CRM should list business records here. WhatsApp remains one module for conversation history and outbound messages.
              </span>
              <Button asChild variant="outline" size="sm" className="bg-white">
                <Link to="/inbox">
                  <Inbox className="mr-2 h-4 w-4" />
                  Open WhatsApp
                </Link>
              </Button>
            </div>
          </div>
        </main>
      </div>
    </div>
  );
};

export default CrmWorkspace;

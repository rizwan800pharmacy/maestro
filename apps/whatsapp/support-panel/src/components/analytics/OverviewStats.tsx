import React from 'react';

interface Stat {
  label: string;
  value: number;
  icon: React.ComponentType<any>;
}

interface OverviewStatsProps {
  stats: Stat[];
}

const cardPalettes = [
  {
    ring: 'ring-sky-200',
    bg: 'from-sky-500 to-cyan-500',
    soft: 'bg-sky-50',
    text: 'text-sky-700',
  },
  {
    ring: 'ring-amber-200',
    bg: 'from-amber-500 to-orange-500',
    soft: 'bg-amber-50',
    text: 'text-amber-700',
  },
  {
    ring: 'ring-emerald-200',
    bg: 'from-emerald-500 to-green-500',
    soft: 'bg-emerald-50',
    text: 'text-emerald-700',
  },
  {
    ring: 'ring-indigo-200',
    bg: 'from-indigo-500 to-blue-500',
    soft: 'bg-indigo-50',
    text: 'text-indigo-700',
  },
];

const OverviewStats: React.FC<OverviewStatsProps> = ({ stats }) => {
  return (
    <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
      {stats.map((stat, index) => {
        const Icon = stat.icon;
        const palette = cardPalettes[index % cardPalettes.length];

        return (
          <div
            key={stat.label}
            className={`relative overflow-hidden rounded-2xl border border-white/70 ring-1 ${palette.ring} ${palette.soft} p-5 shadow-sm`}
          >
            <div className="absolute -right-8 -top-8 h-24 w-24 rounded-full bg-white/50" />
            <div className="relative flex items-center justify-between">
              <div>
                <p className={`text-xs font-semibold uppercase tracking-[0.08em] ${palette.text}`}>{stat.label}</p>
                <p className="mt-2 text-3xl font-bold text-slate-900">{stat.value}</p>
              </div>
              <div className={`h-12 w-12 rounded-xl bg-gradient-to-br ${palette.bg} text-white flex items-center justify-center shadow-md`}>
                <Icon className="w-6 h-6" />
              </div>
            </div>
          </div>
        );
      })}
    </div>
  );
};

export default OverviewStats;

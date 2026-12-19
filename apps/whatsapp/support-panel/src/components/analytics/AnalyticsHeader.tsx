import React from 'react';
import { ArrowLeft, RefreshCw, Calendar as CalendarIcon, BarChart3, Filter } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Calendar as DatePicker } from '@/components/ui/calendar';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { format } from 'date-fns';
import { Link } from 'react-router-dom';
import { DateRange } from 'react-day-picker';

interface AnalyticsHeaderProps {
  selectedDepartment: string;
  setSelectedDepartment: (value: string) => void;
  selectedDateRange: DateRange | undefined;
  setSelectedDateRange: (range: DateRange | undefined) => void;
  onApplyDateRange: () => void;
  onClearDateRange: () => void;
  handleRefresh: () => void;
  refreshing: boolean;
  departments: any[];
}

const AnalyticsHeader: React.FC<AnalyticsHeaderProps> = ({
  selectedDepartment,
  setSelectedDepartment,
  selectedDateRange,
  setSelectedDateRange,
  onApplyDateRange,
  onClearDateRange,
  handleRefresh,
  refreshing,
  departments
}) => {
  const dateSummary = selectedDateRange?.from
    ? selectedDateRange.to
      ? `${format(selectedDateRange.from, 'LLL dd, y')} - ${format(selectedDateRange.to, 'LLL dd, y')}`
      : format(selectedDateRange.from, 'LLL dd, y')
    : 'All dates';

  return (
    <div className="relative overflow-hidden border-b border-sky-200/70 bg-gradient-to-r from-sky-100 via-cyan-50 to-emerald-50">
      <div className="absolute inset-0 pointer-events-none opacity-40 [background-image:radial-gradient(circle_at_20%_20%,#38bdf8_0,transparent_40%),radial-gradient(circle_at_80%_20%,#34d399_0,transparent_35%)]" />
      <div className="relative w-full px-4 sm:px-6 lg:px-8 py-5 space-y-4">
        <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
          <div className="flex items-start sm:items-center gap-3">
            <Link to="/dashboard">
              <Button variant="outline" size="sm" className="bg-white/80 border-sky-200 hover:bg-white">
                <ArrowLeft className="w-4 h-4 mr-2" />
                Back to Chat
              </Button>
            </Link>
            <div>
              <h1 className="text-2xl font-bold text-slate-900 flex items-center gap-2">
                <BarChart3 className="w-6 h-6 text-sky-600" />
                Performance Command Center
              </h1>
              <p className="text-sm text-slate-600">Live operations trends, team activity, and customer response intelligence.</p>
            </div>
          </div>

          <div className="flex items-center gap-2">
            <span className="inline-flex items-center gap-1 rounded-full bg-white/80 px-3 py-1 text-xs font-medium text-slate-700 border border-sky-200">
              <Filter className="w-3.5 h-3.5" />
              {selectedDepartment === 'all' ? 'All Departments' : selectedDepartment}
            </span>
            <span className="inline-flex items-center rounded-full bg-white/80 px-3 py-1 text-xs font-medium text-slate-700 border border-emerald-200">
              {dateSummary}
            </span>
          </div>
        </div>

        <div className="grid grid-cols-1 xl:grid-cols-[220px_1fr_auto] gap-3 items-stretch">
          <Select value={selectedDepartment} onValueChange={setSelectedDepartment}>
            <SelectTrigger className="h-11 bg-white/90 border-sky-200 text-slate-800">
              <SelectValue placeholder="Select Department" />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="all">All Departments</SelectItem>
              {departments.filter((dept) => dept.is_active).map((dept) => (
                <SelectItem key={dept.id} value={dept.name}>
                  {dept.name}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>

          <div className="flex flex-wrap items-center gap-2 rounded-xl border border-sky-200 bg-white/80 px-3 py-2">
            <Popover>
              <PopoverTrigger asChild>
                <Button
                  variant="outline"
                  className={`h-9 min-w-[260px] justify-start text-left font-normal bg-white ${!selectedDateRange?.from && !selectedDateRange?.to ? 'text-muted-foreground' : ''}`}
                >
                  <CalendarIcon className="mr-2 h-4 w-4 text-sky-600" />
                  {selectedDateRange?.from ? (
                    selectedDateRange.to ? (
                      <>
                        {format(selectedDateRange.from, 'LLL dd, y')} - {format(selectedDateRange.to, 'LLL dd, y')}
                      </>
                    ) : (
                      format(selectedDateRange.from, 'LLL dd, y')
                    )
                  ) : (
                    <span>Pick a date range</span>
                  )}
                </Button>
              </PopoverTrigger>
              <PopoverContent className="w-auto p-0" align="start">
                <DatePicker
                  initialFocus
                  mode="range"
                  defaultMonth={selectedDateRange?.from}
                  selected={selectedDateRange}
                  onSelect={setSelectedDateRange}
                  numberOfMonths={2}
                />
              </PopoverContent>
            </Popover>

            {(selectedDateRange?.from || selectedDateRange?.to) && (
              <>
                <Button size="sm" className="h-9 bg-sky-600 hover:bg-sky-700" onClick={onApplyDateRange}>
                  Apply
                </Button>
                <Button variant="ghost" size="sm" className="h-9" onClick={onClearDateRange}>
                  Clear
                </Button>
              </>
            )}
          </div>

          <Button
            variant="outline"
            className="h-11 bg-white/90 border-sky-200 hover:bg-white"
            onClick={handleRefresh}
            disabled={refreshing}
          >
            <RefreshCw className={`w-4 h-4 mr-2 text-sky-600 ${refreshing ? 'animate-spin' : ''}`} />
            {refreshing ? 'Refreshing...' : 'Refresh Data'}
          </Button>
        </div>
      </div>
    </div>
  );
};

export default AnalyticsHeader;

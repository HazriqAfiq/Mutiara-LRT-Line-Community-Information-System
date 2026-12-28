/**
 * pages/admin/ManageFeedbackPage.jsx
 * Route: /admin/feedback
 *
 * Administrator Community Feedback & Complaints Management Portal.
 * Features:
 *   - Stat counters (Total, Pending, In Progress, Resolved)
 *   - Search by Ref No, title, complainant name, or location
 *   - Filter by Category & Status
 *   - Complainant name and email
 *   - Quick action link to review ticket and post official responses
 */
import { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import {
  MessageSquare,
  Search,
  RefreshCw,
  Eye,
  User,
  Clock,
  CheckCircle2,
  AlertCircle,
  Tag,
  MapPin,
  Calendar,
  ChevronRight,
  ShieldAlert,
} from 'lucide-react';
import { getAllFeedback } from '../../services/feedbackService';
import { formatDate } from '../../utils/dateUtils';
import SearchBar from '../../components/common/SearchBar';
import FilterSelect from '../../components/common/FilterSelect';
import StatusBadge from '../../components/common/StatusBadge';
import LoadingSpinner from '../../components/common/LoadingSpinner';
import EmptyState from '../../components/common/EmptyState';

const CATEGORY_OPTIONS = [
  { value: '', label: 'All Categories' },
  { value: 'Construction Noise', label: 'Construction Noise' },
  { value: 'Road Access', label: 'Road Access' },
  { value: 'Pedestrian Safety', label: 'Pedestrian Safety' },
  { value: 'Traffic Disruption', label: 'Traffic Disruption' },
  { value: 'Business Access', label: 'Business Access' },
  { value: 'Other', label: 'Other' },
];

const STATUS_OPTIONS = [
  { value: '', label: 'All Statuses' },
  { value: 'pending', label: 'Pending Review' },
  { value: 'in_progress', label: 'In Progress' },
  { value: 'resolved', label: 'Resolved' },
];

export default function ManageFeedbackPage() {
  const [feedbacks, setFeedbacks] = useState([]);
  const [countsMeta, setCountsMeta] = useState({
    total: 0,
    pending: 0,
    in_progress: 0,
    resolved: 0,
  });
  const [loading, setLoading]     = useState(true);
  const [error, setError]         = useState(null);

  const [search, setSearch]       = useState('');
  const [category, setCategory]   = useState('');
  const [status, setStatus]       = useState('');
  const [locationFilter, setLocationFilter] = useState('');
  const [dateFrom, setDateFrom]   = useState('');
  const [dateTo, setDateTo]       = useState('');

  const fetchData = async () => {
    setLoading(true);
    setError(null);
    try {
      const fbRes = await getAllFeedback({
        search: search.trim() || undefined,
        category: category || undefined,
        status: status || undefined,
        location: locationFilter.trim() || undefined,
        date_from: dateFrom || undefined,
        date_to: dateTo || undefined,
        with_meta: true,
      });

      const list = Array.isArray(fbRes.data) ? fbRes.data : [];
      setFeedbacks(list);

      if (fbRes.meta) {
        setCountsMeta(fbRes.meta);
      } else {
        setCountsMeta({
          total: list.length,
          pending: list.filter((f) => f.status === 'pending').length,
          in_progress: list.filter((f) => f.status === 'in_progress').length,
          resolved: list.filter((f) => f.status === 'resolved').length,
        });
      }
    } catch (err) {
      console.error('Failed to load feedback tickets:', err);
      setError('Unable to load complaints list. Please try again.');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    const timer = setTimeout(() => {
      fetchData();
    }, 200);
    return () => clearTimeout(timer);
  }, [search, category, status, locationFilter, dateFrom, dateTo]);

  const handleResetFilters = () => {
    setSearch('');
    setCategory('');
    setStatus('');
    setLocationFilter('');
    setDateFrom('');
    setDateTo('');
  };

  const hasActiveFilters = Boolean(search || category || status || locationFilter || dateFrom || dateTo);

  // Overall counts returned directly by Laravel meta summary
  const totalCount      = countsMeta.total;
  const pendingCount    = countsMeta.pending;
  const inProgressCount = countsMeta.in_progress;
  const resolvedCount   = countsMeta.resolved;

  return (
    <div className="p-4 sm:p-6 lg:p-8 space-y-6">
      {/* Header */}
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-gray-200">
        <div>
          <h2 className="text-xl font-bold" style={{ color: 'var(--color-navy)' }}>
            Community Feedback & Complaints
          </h2>
          <p className="text-xs text-gray-500">
            Review community complaints, investigate construction impacts, and coordinate official responses.
          </p>
        </div>
      </div>

      {/* Metric Counters Strip */}
      <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
        <div className="card p-3 sm:p-4 bg-white rounded-2xl border border-gray-100 shadow-xs flex items-center gap-3">
          <div className="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
            <MessageSquare size={18} />
          </div>
          <div>
            <div className="text-xs font-semibold text-gray-600 uppercase tracking-wider">
              Total Listed
            </div>
            <div className="text-lg font-bold text-gray-900 leading-tight">
              {totalCount}
            </div>
          </div>
        </div>

        <div className="card p-3 sm:p-4 bg-white rounded-2xl border border-gray-100 shadow-xs flex items-center gap-3">
          <div className="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
            <Clock size={18} />
          </div>
          <div>
            <div className="text-xs font-semibold text-gray-600 uppercase tracking-wider">
              Pending
            </div>
            <div className="text-lg font-bold text-amber-700 leading-tight">
              {pendingCount}
            </div>
          </div>
        </div>

        <div className="card p-3 sm:p-4 bg-white rounded-2xl border border-gray-100 shadow-xs flex items-center gap-3">
          <div className="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
            <ShieldAlert size={18} />
          </div>
          <div>
            <div className="text-xs font-semibold text-gray-600 uppercase tracking-wider">
              In Progress
            </div>
            <div className="text-lg font-bold text-blue-700 leading-tight">
              {inProgressCount}
            </div>
          </div>
        </div>

        <div className="card p-3 sm:p-4 bg-white rounded-2xl border border-gray-100 shadow-xs flex items-center gap-3">
          <div className="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
            <CheckCircle2 size={18} />
          </div>
          <div>
            <div className="text-xs font-semibold text-gray-600 uppercase tracking-wider">
              Resolved
            </div>
            <div className="text-lg font-bold text-emerald-700 leading-tight">
              {resolvedCount}
            </div>
          </div>
        </div>
      </div>

      {/* Filter Toolbar */}
      <div className="card p-4 bg-white rounded-2xl border border-gray-100 shadow-sm">
        <div className="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
          <div className="md:col-span-6">
            <SearchBar
              value={search}
              onChange={setSearch}
              placeholder="Search by Ref # (e.g. FB-0001), title, or complainant name..."
              id="admin-feedback-search"
            />
          </div>

          <div className="md:col-span-3">
            <FilterSelect
              value={category}
              onChange={setCategory}
              options={CATEGORY_OPTIONS}
              id="admin-feedback-category"
              label="Filter Category"
            />
          </div>

          <div className="md:col-span-3 flex items-center gap-2">
            <div className="w-full">
              <FilterSelect
                value={status}
                onChange={setStatus}
                options={STATUS_OPTIONS}
                id="admin-feedback-status"
                label="Filter Status"
              />
            </div>

            {hasActiveFilters && (
              <button
                onClick={handleResetFilters}
                className="btn btn-ghost btn-sm text-xs text-gray-500 hover:text-gray-800 flex items-center gap-1 flex-shrink-0"
                title="Reset filters"
              >
                <RefreshCw size={12} />
              </button>
            )}
          </div>
        </div>

        {/* Discreet location & date range filter row */}
        <div className="grid grid-cols-1 md:grid-cols-12 gap-3 items-center mt-3 pt-3 border-t border-gray-100">
          <div className="md:col-span-6 relative">
            <MapPin size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none" />
            <input
              type="text"
              value={locationFilter}
              onChange={(e) => setLocationFilter(e.target.value)}
              placeholder="Filter by corridor or location..."
              aria-label="Filter by location"
              className="form-input pl-8 text-xs py-1.5"
            />
          </div>
          <div className="md:col-span-3 flex items-center gap-2">
            <Calendar size={14} className="text-gray-400 flex-shrink-0" />
            <input
              type="date"
              value={dateFrom}
              onChange={(e) => setDateFrom(e.target.value)}
              aria-label="Submitted from date"
              title="From date"
              className="form-input text-xs py-1.5"
            />
          </div>
          <div className="md:col-span-3 flex items-center gap-2">
            <span className="text-xs text-gray-400 flex-shrink-0">to</span>
            <input
              type="date"
              value={dateTo}
              onChange={(e) => setDateTo(e.target.value)}
              aria-label="Submitted to date"
              title="To date"
              className="form-input text-xs py-1.5"
            />
          </div>
        </div>

        {/* Results counter */}
        {!loading && !error && (
          <div className="flex items-center justify-between text-xs text-gray-500 mt-3 pt-3 border-t border-gray-100">
            <span>
              Showing <strong>{feedbacks.length}</strong> complaints
              {hasActiveFilters && ' (filtered)'}
            </span>
            <span className="text-gray-600">
              Select Review to view the details and send a response.
            </span>
          </div>
        )}
      </div>

      {/* Feedback Table */}
      {loading ? (
        <div className="py-20 flex justify-center">
          <LoadingSpinner message="Loading community complaints..." />
        </div>
      ) : error ? (
        <div className="card p-8 bg-white border border-red-200 text-center max-w-lg mx-auto">
          <p className="text-sm text-red-600 mb-3">{error}</p>
          <button onClick={fetchData} className="btn btn-outline text-xs">
            Retry
          </button>
        </div>
      ) : feedbacks.length === 0 ? (
        <div className="card p-8 bg-white border border-gray-100">
          <EmptyState
            title="No complaints found"
            message={
              hasActiveFilters
                ? 'No feedback submissions match your active filter settings.'
                : 'No community feedback has been submitted yet.'
            }
            actionLabel={hasActiveFilters ? 'Reset Filters' : undefined}
            onAction={hasActiveFilters ? handleResetFilters : undefined}
          />
        </div>
      ) : (
        <>
          {/* Cards for phones, tablets and small laptops */}
          <div className="xl:hidden grid grid-cols-1 md:grid-cols-2 gap-4">
            {feedbacks.map((item) => (
              <div
                key={item.id}
                className="card p-5 bg-white rounded-2xl border border-gray-100 shadow-sm flex flex-col gap-3"
              >
                <div className="flex items-center justify-between gap-2">
                  <span className="font-mono text-xs font-bold text-gray-700">
                    {item.reference_number}
                  </span>
                  <StatusBadge status={item.status} type="feedback" />
                </div>

                <h3 className="font-bold text-sm text-gray-900 leading-snug">{item.title}</h3>

                <div className="space-y-1 text-xs text-gray-600">
                  <p className="flex items-center gap-1.5">
                    <Tag size={12} className="text-teal-600 flex-shrink-0" />
                    {item.category}
                  </p>
                  <p className="flex items-center gap-1.5">
                    <User size={12} className="text-gray-400 flex-shrink-0" />
                    {item.user?.name || 'Community User'}, {formatDate(item.created_at)}
                  </p>
                  <p className="flex items-center gap-1.5">
                    <MapPin size={12} className="text-gray-400 flex-shrink-0" />
                    {item.location}
                  </p>
                </div>

                <Link
                  to={`/admin/feedback/${item.id}`}
                  aria-label={`Review ${item.reference_number}`}
                  className="btn btn-outline btn-sm w-full mt-auto inline-flex items-center justify-center gap-1 text-xs"
                >
                  Review <ChevronRight size={12} />
                </Link>
              </div>
            ))}
          </div>

          {/* Table for wide screens */}
          <div className="hidden xl:block card bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div className="overflow-x-auto">
              <table className="w-full table-fixed text-left text-xs sm:text-sm">
                <thead
                  className="text-xs uppercase tracking-wider text-gray-500 border-b border-gray-100 font-bold"
                  style={{ backgroundColor: 'var(--color-gray-50)' }}
                >
                  <tr>
                    <th className="px-3 py-3.5 w-[88px]">Ref #</th>
                    <th className="px-3 py-3.5">Complaint Title & Scope</th>
                    <th className="px-3 py-3.5 w-[160px]">Submitted By</th>
                    <th className="px-3 py-3.5 w-[17%]">Location</th>
                    <th className="px-3 py-3.5 w-[104px]">Submitted</th>
                    <th className="px-3 py-3.5 w-[124px]">Status</th>
                    <th className="px-3 py-3.5 w-[124px] text-right">Action</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-gray-100 text-xs">
                  {feedbacks.map((item) => {
                    const complainant = item.user;
                    return (
                      <tr
                        key={item.id}
                        className="hover:bg-teal-50/20 transition-colors"
                      >
                        <td className="px-3 py-3.5 font-mono font-bold text-gray-900 whitespace-nowrap">
                          <Link
                            to={`/admin/feedback/${item.id}`}
                            className="underline-offset-2 hover:underline"
                            style={{ color: 'var(--color-teal-dark)' }}
                          >
                            {item.reference_number}
                          </Link>
                        </td>

                        <td className="px-3 py-3.5">
                          <p className="font-bold text-gray-900 line-clamp-2">{item.title}</p>
                          <p className="text-xs text-gray-500 flex items-center gap-1 mt-0.5">
                            <Tag size={10} className="text-teal-600" />
                            <span>{item.category}</span>
                          </p>
                        </td>

                        <td className="px-3 py-3.5 text-gray-700 whitespace-nowrap">
                          <div className="flex items-center gap-1.5">
                            <User size={12} className="text-gray-400 flex-shrink-0" />
                            <span className="font-semibold text-gray-900">
                              {complainant?.name || 'Community User'}
                            </span>
                          </div>
                          {complainant?.email && (
                            <div className="text-xs text-gray-600 pl-4 truncate max-w-[140px]">
                              {complainant.email}
                            </div>
                          )}
                        </td>

                        <td className="px-3 py-3.5 text-gray-600">
                          <span className="flex items-center gap-1">
                            <MapPin size={11} className="text-gray-400 flex-shrink-0" />
                            <span className="line-clamp-2">{item.location}</span>
                          </span>
                        </td>

                        <td className="px-3 py-3.5 text-gray-500 whitespace-nowrap">
                          {formatDate(item.created_at)}
                        </td>

                        <td className="px-3 py-3.5 whitespace-nowrap">
                          <StatusBadge status={item.status} type="feedback" />
                        </td>

                        <td className="px-3 py-3.5 text-right whitespace-nowrap">
                          <Link
                            to={`/admin/feedback/${item.id}`}
                            aria-label={`Review ${item.reference_number}`}
                            className="btn btn-outline btn-sm inline-flex items-center gap-1 text-xs"
                          >
                            Review <ChevronRight size={12} />
                          </Link>
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          </div>
        </>
      )}
    </div>
  );
}

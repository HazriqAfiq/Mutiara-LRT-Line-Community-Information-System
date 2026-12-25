/**
 * pages/admin/AdminDashboard.jsx
 * Route: /admin/dashboard
 *
 * Executive Administrator Overview & Analytics.
 * Features:
 *   - 7 live KPI cards (Total Feedback, Pending, In Progress, Resolved, Published Announcements, Active Closures, Registered Users)
 *   - Quick action shortcuts (Create Announcement, Add Road Closure, Manage Feedback)
 *   - Visual Recharts:
 *       1. Status distribution (PieChart / Donut)
 *       2. Category distribution (BarChart)
 *   - Recent 5 complaints table with user lookup and quick actions
 *   - Recent 5 announcements overview with status badges
 *   - All data dynamically aggregated from shared service stores
 */
import { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import {
  MessageSquare,
  Clock,
  RefreshCw,
  CheckCircle2,
  Megaphone,
  AlertTriangle,
  Users,
  PlusCircle,
  ArrowRight,
  Eye,
  ExternalLink,
  BarChart3,
  Calendar,
  Tag,
  FileText,
  Download,
  Printer,
  X,
  FileCheck2,
  PieChart as PieChartIcon,
  TrendingUp,
} from 'lucide-react';
import { generateReport, getReports, viewReport, exportReportCSV } from '../../services/reportService';
import {
  ResponsiveContainer,
  PieChart,
  Pie,
  Cell,
  Tooltip as RechartsTooltip,
  Legend,
  BarChart,
  Bar,
  XAxis,
  YAxis,
  CartesianGrid,
} from 'recharts';
import { getAdminDashboardStats } from '../../services/dashboardService';
import { formatDate } from '../../utils/dateUtils';
import DashboardStatCard from '../../components/common/DashboardStatCard';
import StatusBadge from '../../components/common/StatusBadge';
import LoadingSpinner from '../../components/common/LoadingSpinner';

const PIE_COLORS = {
  Pending: '#F59E0B',
  'In Progress': '#3B82F6',
  Resolved: '#10B981',
};

export default function AdminDashboard() {
  const [stats, setStats]         = useState(null);
  const [savedReports, setSavedReports] = useState([]);
  const [loading, setLoading]     = useState(true);
  const [error, setError]         = useState(null);

  // FeedbackReport state (UML: FeedbackReport.generateReport & viewReport)
  const [currentReport, setCurrentReport]       = useState(null);
  const [generatingReport, setGeneratingReport] = useState(false);
  const [showReportModal, setShowReportModal]   = useState(false);

  const handleGenerateReport = async () => {
    setGeneratingReport(true);
    try {
      const res = await generateReport({
        title: `LRT Mutiara Line Community Grievance Audit Snapshot`,
      });
      setCurrentReport(res.data);
      setSavedReports((prev) => [res.data, ...prev.filter((r) => r.reportId !== res.data.reportId)]);
      setShowReportModal(true);
    } catch (err) {
      console.error('Failed to generate report:', err);
    } finally {
      setGeneratingReport(false);
    }
  };

  const handleViewSavedReport = async (reportId) => {
    try {
      const res = await viewReport(reportId);
      setCurrentReport(res.data);
      setShowReportModal(true);
    } catch (err) {
      console.error('Failed to load saved report:', err);
    }
  };

  useEffect(() => {
    let isMounted = true;

    async function loadDashboard() {
      setLoading(true);
      setError(null);
      try {
        const [statsRes, reportsRes] = await Promise.all([
          getAdminDashboardStats(),
          getReports().catch(() => ({ data: [] })),
        ]);

        if (isMounted) {
          setStats(statsRes.data);
          setSavedReports(Array.isArray(reportsRes.data) ? reportsRes.data : []);
        }
      } catch (err) {
        if (isMounted) {
          console.error('Failed to load admin dashboard stats:', err);
          setError('Unable to aggregate administration statistics. Please refresh the page.');
        }
      } finally {
        if (isMounted) {
          setLoading(false);
        }
      }
    }

    loadDashboard();

    return () => {
      isMounted = false;
    };
  }, []);

  return (
    <div className="p-4 sm:p-6 lg:p-8 space-y-8">
      {/* Top Banner / Quick Actions */}
      <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6 border-b border-gray-200">
        <div>
          <h2 className="text-xl sm:text-2xl font-black text-gray-900" style={{ color: 'var(--color-navy)' }}>
            System Performance & Analytics
          </h2>
          <p className="text-xs sm:text-sm text-gray-500 mt-0.5">
            Real-time monitoring across construction notifications, traffic advisories, and community complaints.
          </p>
        </div>

        {/* Quick Actions Shortcuts */}
        <div className="flex flex-wrap items-center gap-2.5">
          <Link
            to="/admin/announcements/new"
            className="btn btn-primary btn-sm flex items-center gap-1.5 font-bold shadow-xs text-xs"
          >
            <PlusCircle size={14} /> Create Announcement
          </Link>
          <Link
            to="/admin/road-closures/new"
            className="btn btn-secondary btn-sm flex items-center gap-1.5 font-bold shadow-xs text-xs"
          >
            <PlusCircle size={14} /> Add Road Closure
          </Link>
          <Link
            to="/admin/feedback"
            className="btn btn-outline btn-sm flex items-center gap-1.5 font-semibold text-xs"
          >
            <MessageSquare size={14} /> View All Feedback
          </Link>

          {/* FeedbackReport.generateReport action */}
          <button
            type="button"
            disabled={generatingReport}
            onClick={handleGenerateReport}
            className="btn bg-emerald-600 hover:bg-emerald-700 text-white btn-sm flex items-center gap-1.5 font-bold shadow-xs text-xs border-none"
            title="Generate official audit milestone report"
          >
            {generatingReport ? (
              <>
                <span className="w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin" />
                Generating...
              </>
            ) : (
              <>
                <FileText size={14} /> Generate Report
              </>
            )}
          </button>
        </div>
      </div>

      {loading && (
        <div className="py-24 flex justify-center">
          <LoadingSpinner message="Calculating real-time analytics..." />
        </div>
      )}

      {!loading && error && (
        <div className="card p-8 bg-white border border-red-200 text-center max-w-lg mx-auto">
          <p className="text-sm text-red-600 mb-3">{error}</p>
          <button onClick={() => window.location.reload()} className="btn btn-outline text-xs">
            Retry
          </button>
        </div>
      )}

      {!loading && !error && stats && (
        <>
          {/* Section A: Structured KPI Summary Cards */}
          <div className="space-y-5">
            {/* Group 1: Community Feedback Lifecycle */}
            <div>
              <div className="flex items-center justify-between mb-2.5">
                <h3 className="text-xs font-bold uppercase tracking-wider text-slate-500">
                  Community Feedback Lifecycle
                </h3>
                <span className="text-[11px] text-slate-400 font-medium">Grievance Pipeline</span>
              </div>
              <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <DashboardStatCard
                  title="Total Feedback"
                  value={stats.totalComplaints}
                  icon={<MessageSquare size={19} />}
                  color="success"
                  subtitle="All submitted community feedback"
                  link="/admin/feedback"
                />

                <DashboardStatCard
                  title="Pending Review"
                  value={stats.pendingComplaints}
                  icon={<Clock size={19} />}
                  color="success"
                  subtitle="Awaiting liaison assessment"
                  link="/admin/feedback"
                />

                <DashboardStatCard
                  title="In Progress"
                  value={stats.inProgressComplaints}
                  icon={<RefreshCw size={19} />}
                  color="success"
                  subtitle="Active on-site mitigation"
                  link="/admin/feedback"
                />

                <DashboardStatCard
                  title="Resolved"
                  value={stats.resolvedComplaints}
                  icon={<CheckCircle2 size={19} />}
                  color="success"
                  subtitle="Case concluded and mitigated"
                  link="/admin/feedback"
                />
              </div>
            </div>

            {/* Group 2: Transit Operations & Platform Governance */}
            <div>
              <div className="flex items-center justify-between mb-2.5">
                <h3 className="text-xs font-bold uppercase tracking-wider text-slate-500">
                  Transit Operations &amp; Platform Governance
                </h3>
                <span className="text-[11px] text-slate-400 font-medium">Platform Oversight</span>
              </div>
              <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <DashboardStatCard
                  title="Published Announcements"
                  value={stats.publishedAnnouncements}
                  icon={<Megaphone size={19} />}
                  color="success"
                  subtitle={`${stats.totalAnnouncements} total notices logged`}
                  link="/admin/announcements"
                />

                <DashboardStatCard
                  title="Active Road Closures"
                  value={stats.activeRoadClosures}
                  icon={<AlertTriangle size={19} />}
                  color="success"
                  subtitle="Lane restrictions active now"
                  link="/admin/road-closures"
                />

                <DashboardStatCard
                  title="Registered Users"
                  value={stats.totalUsers}
                  icon={<Users size={19} />}
                  color="success"
                  subtitle="Registered community user accounts"
                  link="/admin/users"
                />

                <DashboardStatCard
                  title="Resolution Rate"
                  value={
                    stats.totalComplaints > 0
                      ? `${Math.round((stats.resolvedComplaints / stats.totalComplaints) * 100)}%`
                      : '0%'
                  }
                  icon={<TrendingUp size={19} />}
                  color="success"
                  subtitle={`${stats.resolvedComplaints} of ${stats.totalComplaints} tickets resolved`}
                  link="/admin/feedback"
                />
              </div>
            </div>
          </div>

          {/* Section B & C: Recharts Visualizations */}
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {/* Chart 1: Status Distribution (5 cols) */}
            <div className="lg:col-span-5 card bg-white p-5 rounded-lg border border-gray-200 shadow-xs flex flex-col justify-between">
              <div>
                <div className="flex items-center gap-2 mb-1">
                  <PieChartIcon size={16} className="text-teal-600" />
                  <h3 className="text-sm font-bold text-gray-900">
                    Complaint Status Distribution
                  </h3>
                </div>
                <p className="text-xs text-gray-500 mb-4">
                  Breakdown of all tickets across the resolution pipeline
                </p>
              </div>

              <div className="h-64 w-full">
                <ResponsiveContainer width="100%" height="100%">
                  <PieChart>
                    <Pie
                      data={stats.complaintsByStatus}
                      dataKey="value"
                      nameKey="name"
                      cx="50%"
                      cy="50%"
                      innerRadius={50}
                      outerRadius={80}
                      paddingAngle={4}
                      label={({ name, percent }) => `${name} ${(percent * 100).toFixed(0)}%`}
                    >
                      {stats.complaintsByStatus.map((entry) => (
                        <Cell
                          key={entry.name}
                          fill={PIE_COLORS[entry.name] || 'var(--color-teal)'}
                        />
                      ))}
                    </Pie>
                    <RechartsTooltip
                      formatter={(val, name) => [`${val} complaints`, name]}
                    />
                  </PieChart>
                </ResponsiveContainer>
              </div>

              <div className="flex items-center justify-center gap-4 text-xs pt-3 border-t border-gray-100 flex-wrap">
                <span className="flex items-center gap-1.5 font-medium text-amber-700">
                  <span className="w-2.5 h-2.5 rounded-full bg-amber-500" /> Pending ({stats.pendingComplaints})
                </span>
                <span className="flex items-center gap-1.5 font-medium text-blue-700">
                  <span className="w-2.5 h-2.5 rounded-full bg-blue-500" /> In Progress ({stats.inProgressComplaints})
                </span>
                <span className="flex items-center gap-1.5 font-medium text-emerald-700">
                  <span className="w-2.5 h-2.5 rounded-full bg-emerald-500" /> Resolved ({stats.resolvedComplaints})
                </span>
              </div>
            </div>

            {/* Chart 2: Category Breakdown Bar Chart (7 cols) */}
            <div className="lg:col-span-7 card bg-white p-5 rounded-lg border border-gray-200 shadow-xs flex flex-col justify-between">
              <div>
                <div className="flex items-center gap-2 mb-1">
                  <BarChart3 size={16} className="text-teal-600" />
                  <h3 className="text-sm font-bold text-gray-900">
                    Complaints by Incident Category
                  </h3>
                </div>
                <p className="text-xs text-gray-500 mb-4">
                  Frequency of community reports by environmental and safety factors
                </p>
              </div>

              <div className="h-64 w-full">
                <ResponsiveContainer width="100%" height="100%">
                  <BarChart
                    data={stats.complaintsByCategory}
                    margin={{ top: 10, right: 10, left: -20, bottom: 25 }}
                  >
                    <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#F3F4F6" />
                    <XAxis
                      dataKey="name"
                      tick={{ fontSize: 10, fill: '#6B7280' }}
                      interval={0}
                      angle={-20}
                      textAnchor="end"
                    />
                    <YAxis allowDecimals={false} tick={{ fontSize: 11, fill: '#6B7280' }} />
                    <RechartsTooltip
                      formatter={(val) => [`${val} complaints`, 'Total']}
                      contentStyle={{ borderRadius: '8px', fontSize: '12px' }}
                    />
                    <Bar dataKey="count" fill="var(--color-navy)" radius={[4, 4, 0, 0]} />
                  </BarChart>
                </ResponsiveContainer>
              </div>

              <div className="text-[11px] text-gray-400 text-center pt-3 border-t border-gray-100">
                Data updates automatically as users file tickets or admins resolve cases.
              </div>
            </div>
          </div>

          {/* Section D: Recent 5 Complaints Table */}
          <div className="card bg-white rounded-lg border border-gray-200 shadow-xs overflow-hidden">
            <div className="p-5 border-b border-gray-100 flex items-center justify-between">
              <div>
                <h3 className="text-base font-bold text-gray-900">
                  Recent Community Complaints
                </h3>
                <p className="text-xs text-gray-500">
                  Latest 5 submissions awaiting action or recently modified
                </p>
              </div>

              <Link
                to="/admin/feedback"
                className="text-xs font-semibold text-teal-600 hover:text-teal-800 flex items-center gap-1"
              >
                View All ({stats.totalComplaints}) <ArrowRight size={13} />
              </Link>
            </div>

            <div className="overflow-x-auto">
              <table className="w-full text-left text-xs sm:text-sm">
                <thead
                  className="text-[11px] uppercase tracking-wider text-gray-500 border-b border-gray-100 font-bold"
                  style={{ backgroundColor: 'var(--color-gray-50)' }}
                >
                  <tr>
                    <th className="px-5 py-3">Ref No.</th>
                    <th className="px-5 py-3">Title</th>
                    <th className="px-5 py-3">Category</th>
                    <th className="px-5 py-3">Submitted By</th>
                    <th className="px-5 py-3">Date</th>
                    <th className="px-5 py-3">Status</th>
                    <th className="px-5 py-3 text-right">Action</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-gray-100 text-xs">
                  {stats.recentFeedback.map((item) => (
                    <tr key={item.id} className="hover:bg-teal-50/20 transition-colors">
                      <td className="px-5 py-3.5 font-mono font-bold text-gray-800">
                        {item.reference_number}
                      </td>
                      <td className="px-5 py-3.5 font-semibold text-gray-900 max-w-xs truncate">
                        {item.title}
                      </td>
                      <td className="px-5 py-3.5 text-gray-600">
                        {item.category}
                      </td>
                      <td className="px-5 py-3.5 text-gray-700">
                        {item.user?.name || (item.user_id ? `User #${item.user_id}` : 'Deleted User')}
                      </td>
                      <td className="px-5 py-3.5 text-gray-500 whitespace-nowrap">
                        {formatDate(item.created_at)}
                      </td>
                      <td className="px-5 py-3.5 whitespace-nowrap">
                        <StatusBadge status={item.status} type="feedback" />
                      </td>
                      <td className="px-5 py-3.5 text-right whitespace-nowrap">
                        <Link
                          to={`/admin/feedback/${item.id}`}
                          className="btn btn-outline btn-sm text-[11px] py-1 px-2.5 inline-flex items-center gap-1 hover:border-teal-500 hover:text-teal-600"
                        >
                          <Eye size={12} /> View Details
                        </Link>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </div>

          {/* Section E: Monthly Trends & Saved Report Snapshots */}
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div className="lg:col-span-6 card bg-white p-5 rounded-lg border border-gray-200 shadow-xs flex flex-col justify-between">
              <div>
                <div className="flex items-center justify-between gap-2 mb-1">
                  <div className="flex items-center gap-2">
                    <TrendingUp size={16} className="text-teal-600" />
                    <h3 className="text-sm font-bold text-gray-900">
                      Monthly Submission & Resolution Trend
                    </h3>
                  </div>
                  <span className="text-xs font-bold text-emerald-700">
                    {stats.resolutionRate ?? 0}% Resolved
                  </span>
                </div>
                <p className="text-xs text-gray-500 mb-4">
                  Complaints logged and resolved per calendar month (MYT)
                </p>
              </div>

              {Array.isArray(stats.monthlyTrends) && stats.monthlyTrends.length > 0 ? (
                <div className="h-56 w-full">
                  <ResponsiveContainer width="100%" height="100%">
                    <BarChart
                      data={stats.monthlyTrends}
                      margin={{ top: 10, right: 10, left: -20, bottom: 5 }}
                    >
                      <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#F3F4F6" />
                      <XAxis dataKey="month" tick={{ fontSize: 11, fill: '#6B7280' }} />
                      <YAxis allowDecimals={false} tick={{ fontSize: 11, fill: '#6B7280' }} />
                      <RechartsTooltip contentStyle={{ borderRadius: '8px', fontSize: '12px' }} />
                      <Legend wrapperStyle={{ fontSize: '11px' }} />
                      <Bar dataKey="total" name="Total Logged" fill="#12375B" radius={[4, 4, 0, 0]} />
                      <Bar dataKey="resolved" name="Resolved" fill="#10B981" radius={[4, 4, 0, 0]} />
                    </BarChart>
                  </ResponsiveContainer>
                </div>
              ) : (
                <div className="py-12 text-center text-xs text-gray-400">
                  No monthly submission records yet.
                </div>
              )}
            </div>

            <div className="lg:col-span-6 card bg-white p-5 rounded-lg border border-gray-200 shadow-xs flex flex-col justify-between">
              <div className="flex items-center justify-between pb-3 border-b border-gray-100 mb-3">
                <div>
                  <h3 className="text-sm font-bold text-gray-900 flex items-center gap-2">
                    <FileCheck2 size={16} className="text-emerald-600" />
                    Saved Audit Report Snapshots
                  </h3>
                  <p className="text-xs text-gray-500">
                    Immutable historical snapshots with CSV export
                  </p>
                </div>
                <span className="text-xs font-semibold text-gray-500">
                  {savedReports.length} saved
                </span>
              </div>

              {savedReports.length === 0 ? (
                <div className="py-10 text-center text-xs text-gray-400">
                  No report snapshots generated yet. Click &ldquo;Generate Report&rdquo; above to archive a snapshot.
                </div>
              ) : (
                <div className="space-y-2 max-h-56 overflow-y-auto pr-1">
                  {savedReports.slice(0, 6).map((rep) => (
                    <div
                      key={rep.reportId}
                      className="p-3 rounded-xl border border-gray-100 bg-gray-50/60 hover:bg-white hover:border-teal-200 transition-colors flex items-center justify-between gap-3"
                    >
                      <div className="min-w-0">
                        <div className="flex items-center gap-2">
                          <span className="font-mono text-[11px] font-bold text-emerald-800 bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 rounded">
                            {rep.reportId}
                          </span>
                          <span className="text-xs font-bold text-gray-900 truncate">
                            {rep.title}
                          </span>
                        </div>
                        <p className="text-[11px] text-gray-500 mt-0.5">
                          {rep.totalFeedback} total • {rep.resolvedFeedback} resolved ({rep.resolutionRate}%) • {formatDate(rep.generatedDate)}
                        </p>
                      </div>
                      <div className="flex items-center gap-1.5 flex-shrink-0">
                        <button
                          type="button"
                          onClick={() => handleViewSavedReport(rep.reportId)}
                          className="btn btn-outline btn-xs text-[11px] py-1 px-2"
                        >
                          View
                        </button>
                        <button
                          type="button"
                          onClick={() => exportReportCSV(rep)}
                          className="btn btn-ghost btn-xs text-[11px] py-1 px-2 text-teal-700"
                          title="Download CSV"
                        >
                          <Download size={12} />
                        </button>
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </div>
          </div>

          {/* Section F: Recent Announcements Overview */}
          <div className="card bg-white rounded-lg border border-gray-200 shadow-xs p-5">
            <div className="flex items-center justify-between pb-4 border-b border-gray-100 mb-4">
              <div>
                <h3 className="text-base font-bold text-gray-900">
                  Latest Announcements Overview
                </h3>
                <p className="text-xs text-gray-500">
                  Recent construction updates and public notices
                </p>
              </div>

              <Link
                to="/admin/announcements"
                className="text-xs font-semibold text-teal-600 hover:text-teal-800 flex items-center gap-1"
              >
                Manage All ({stats.totalAnnouncements}) <ArrowRight size={13} />
              </Link>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
              {stats.recentAnnouncements.slice(0, 3).map((item) => (
                <div
                  key={item.id}
                  className="p-4 rounded-xl border border-gray-100 bg-gray-50/50 hover:bg-white hover:border-teal-200 transition-all flex flex-col justify-between"
                >
                  <div>
                    <div className="flex items-center justify-between gap-2 mb-2">
                      <span className="text-[11px] font-bold text-teal-700 uppercase tracking-wider">
                        {item.category}
                      </span>
                      <StatusBadge status={item.status} type="announcement" />
                    </div>
                    <h4 className="text-xs font-bold text-gray-900 line-clamp-2 mb-2">
                      {item.title}
                    </h4>
                  </div>

                  <div className="flex items-center justify-between pt-2 border-t border-gray-100 text-[11px] text-gray-400">
                    <span>{formatDate(item.created_at)}</span>
                    <Link
                      to={`/admin/announcements/${item.id}/edit`}
                      className="text-teal-600 hover:underline font-semibold"
                    >
                      Edit Notice
                    </Link>
                  </div>
                </div>
              ))}
            </div>
          </div>
        </>
      )}

      {/* FeedbackReport Viewer Modal (UML: FeedbackReport.viewReport) */}
      {showReportModal && currentReport && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs animate-in fade-in duration-200">
          <div className="bg-white rounded-2xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl border border-gray-100 max-h-[90vh] overflow-y-auto space-y-6">
            {/* Modal Header */}
            <div className="flex items-start justify-between pb-4 border-b border-gray-200">
              <div>
                <div className="flex items-center gap-2 mb-1">
                  <span className="font-mono text-xs font-bold text-emerald-800 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded">
                    {currentReport.reportId}
                  </span>
                  <span className="text-[11px] font-bold text-gray-500 uppercase tracking-wider">
                    Official Grievance Audit Milestone
                  </span>
                </div>
                <h3 className="text-lg sm:text-xl font-bold text-gray-900 leading-snug">
                  {currentReport.title}
                </h3>
                <p className="text-xs text-gray-500 mt-1">
                  Generated on {formatDate(currentReport.generatedDate)} by {currentReport.generatedBy}
                </p>
              </div>

              <button
                onClick={() => setShowReportModal(false)}
                className="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition-colors"
              >
                <X size={18} />
              </button>
            </div>

            {/* Core Metrics Grid (UML: totalFeedback, resolvedFeedback) */}
            <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
              <div className="p-3 bg-gray-50 rounded-xl text-center border border-gray-100">
                <span className="text-[10px] font-bold uppercase text-gray-400 block">Total Feedback</span>
                <span className="text-xl font-black text-gray-900">{currentReport.totalFeedback}</span>
              </div>
              <div className="p-3 bg-emerald-50 rounded-xl text-center border border-emerald-100">
                <span className="text-[10px] font-bold uppercase text-emerald-700 block">Resolved</span>
                <span className="text-xl font-black text-emerald-700">{currentReport.resolvedFeedback}</span>
              </div>
              <div className="p-3 bg-blue-50 rounded-xl text-center border border-blue-100">
                <span className="text-[10px] font-bold uppercase text-blue-700 block">In Progress</span>
                <span className="text-xl font-black text-blue-700">{currentReport.inProgressFeedback}</span>
              </div>
              <div className="p-3 bg-amber-50 rounded-xl text-center border border-amber-100">
                <span className="text-[10px] font-bold uppercase text-amber-700 block">Pending</span>
                <span className="text-xl font-black text-amber-700">{currentReport.pendingFeedback}</span>
              </div>
            </div>

            {/* Resolution Progress Bar */}
            <div className="p-4 bg-gray-50 rounded-xl border border-gray-100 space-y-2">
              <div className="flex items-center justify-between text-xs font-bold text-gray-800">
                <span>Resolution Progress Efficiency</span>
                <span className="text-emerald-700">{currentReport.resolutionRate}% Complete</span>
              </div>
              <div className="w-full bg-gray-200 h-2.5 rounded-full overflow-hidden">
                <div
                  className="bg-emerald-500 h-full rounded-full transition-all duration-500"
                  style={{ width: `${currentReport.resolutionRate}%` }}
                />
              </div>
            </div>

            {/* Disruption Type Classification */}
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
              <div className="p-4 rounded-xl bg-blue-50/60 border border-blue-100 space-y-1">
                <span className="text-[10px] font-bold uppercase tracking-wider text-blue-700 block">
                  Commercial Business Stakeholders
                </span>
                <div className="text-lg font-black text-blue-950">{currentReport.businessFeedbackCount} Reports</div>
                <p className="text-[11px] text-blue-800">Shopkeeper access, loading bay, and customer foot traffic complaints.</p>
              </div>

              <div className="p-4 rounded-xl bg-teal-50/60 border border-teal-100 space-y-1">
                <span className="text-[10px] font-bold uppercase tracking-wider text-teal-700 block">
                  Residential & Commuter Concerns
                </span>
                <div className="text-lg font-black text-teal-950">{currentReport.residentComplaintCount} Reports</div>
                <p className="text-[11px] text-teal-800">Late piling noise, dust dispersion, and pedestrian detour safety issues.</p>
              </div>
            </div>

            {/* Category Breakdown Table */}
            <div>
              <h4 className="text-xs font-bold uppercase tracking-wider text-gray-400 mb-2">
                Category Distribution Breakdown
              </h4>
              <div className="rounded-xl border border-gray-100 overflow-hidden text-xs">
                <table className="w-full text-left">
                  <thead className="bg-gray-50 text-gray-500 text-[11px] uppercase font-bold border-b border-gray-100">
                    <tr>
                      <th className="px-4 py-2">Category</th>
                      <th className="px-4 py-2 text-right">Tickets</th>
                      <th className="px-4 py-2 text-right">% of Total</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-gray-100">
                    {Object.entries(currentReport.categoryCounts || {}).map(([cat, count]) => (
                      <tr key={cat} className="hover:bg-gray-50">
                        <td className="px-4 py-2 font-medium text-gray-800">{cat}</td>
                        <td className="px-4 py-2 text-right font-bold text-gray-900">{count}</td>
                        <td className="px-4 py-2 text-right text-gray-500">
                          {Math.round((count / (currentReport.totalFeedback || 1)) * 100)}%
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>

            {/* Modal Actions */}
            <div className="pt-4 border-t border-gray-100 flex flex-wrap items-center justify-between gap-3">
              <span className="text-[11px] text-gray-400 font-medium">
                Official Platform Summary & Resolution Report
              </span>

              <div className="flex items-center gap-2">
                <button
                  type="button"
                  onClick={() => exportReportCSV(currentReport)}
                  className="btn btn-outline btn-sm text-xs flex items-center gap-1.5 font-bold"
                >
                  <Download size={13} /> Export to CSV
                </button>
                <button
                  type="button"
                  onClick={() => window.print()}
                  className="btn btn-secondary btn-sm text-xs flex items-center gap-1.5 font-bold"
                >
                  <Printer size={13} /> Print Report
                </button>
                <button
                  type="button"
                  onClick={() => setShowReportModal(false)}
                  className="btn btn-primary btn-sm text-xs px-4"
                >
                  Close
                </button>
              </div>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}

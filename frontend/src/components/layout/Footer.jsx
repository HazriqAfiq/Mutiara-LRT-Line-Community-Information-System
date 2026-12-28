/**
 * components/layout/Footer.jsx
 *
 * High-contrast, precise civic infrastructure footer:
 * - Clear visual hierarchy with pure white & amber typography
 * - High WCAG AAA contrast ratio on dark navy background (#0c2640)
 * - Explicit text colors on all links (prevents teal default inheritance)
 * - 4 organized columns: Brand & Info, Navigation, Public Services, Direct Contact
 * - Bottom bar with copyright and CMT322 academic prototype disclaimer
 */
import { Link } from 'react-router-dom';
import {
  Mail,
  Phone,
  MapPin,
  Clock,
  ArrowUpRight,
  ShieldAlert,
  ExternalLink,
} from 'lucide-react';
import PenangLRTLogo from '../common/PenangLRTLogo';

export default function Footer() {
  return (
    <footer
      className="text-white border-t border-slate-700/80 relative z-30"
      style={{ backgroundColor: '#0c2640' }}
    >
      {/* ── Main Footer Grid ───────────────────────────────────────── */}
      <div className="max-w-[1200px] mx-auto px-4 sm:px-6 pt-12 pb-10">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-8 lg:gap-10">

          {/* Column 1: Project Identity & Scope (4 cols) */}
          <div className="lg:col-span-4 space-y-4">
            <Link to="/" className="inline-block group">
              <PenangLRTLogo variant="light" />
            </Link>

            <p className="text-xs sm:text-sm text-slate-300 font-medium tracking-wide">
              Connect . Inform . Engage
            </p>
          </div>

          {/* Column 2: Quick Links (3 cols) */}
          <div className="lg:col-span-3 space-y-3">
            <h4 className="text-xs font-bold uppercase tracking-wider text-[#F4B942]">
              Navigation
            </h4>
            <ul className="space-y-2.5 text-xs sm:text-sm">
              <li>
                <Link
                  to="/"
                  className="text-slate-200 hover:text-white hover:translate-x-1 transition-all inline-flex items-center gap-1.5"
                >
                  <span className="text-[#F4B942] text-[10px]">▸</span>
                  <span>Home</span>
                </Link>
              </li>
              <li>
                <Link
                  to="/about"
                  className="text-slate-200 hover:text-white hover:translate-x-1 transition-all inline-flex items-center gap-1.5"
                >
                  <span className="text-[#F4B942] text-[10px]">▸</span>
                  <span>About Project</span>
                </Link>
              </li>
              <li>
                <Link
                  to="/announcements"
                  className="text-slate-200 hover:text-white hover:translate-x-1 transition-all inline-flex items-center gap-1.5"
                >
                  <span className="text-[#F4B942] text-[10px]">▸</span>
                  <span>Construction Updates</span>
                </Link>
              </li>
              <li>
                <Link
                  to="/road-closures"
                  className="text-slate-200 hover:text-white hover:translate-x-1 transition-all inline-flex items-center gap-1.5"
                >
                  <span className="text-[#F4B942] text-[10px]">▸</span>
                  <span>Traffic Advisories</span>
                </Link>
              </li>
              <li>
                <Link
                  to="/feedback/new"
                  className="text-slate-200 hover:text-white hover:translate-x-1 transition-all inline-flex items-center gap-1.5"
                >
                  <span className="text-[#F4B942] text-[10px]">▸</span>
                  <span>Submit Community Feedback</span>
                </Link>
              </li>
            </ul>
          </div>

          {/* Column 3: Community Services & Portals (2 cols) */}
          <div className="lg:col-span-2 space-y-3">
            <h4 className="text-xs font-bold uppercase tracking-wider text-[#F4B942]">
              Portals
            </h4>
            <ul className="space-y-2.5 text-xs sm:text-sm">
              <li>
                <Link
                  to="/login"
                  className="text-slate-200 hover:text-white hover:translate-x-1 transition-all inline-flex items-center gap-1.5"
                >
                  <span className="text-[#F4B942] text-[10px]">▸</span>
                  <span>Login Account</span>
                </Link>
              </li>
              <li>
                <Link
                  to="/register"
                  className="text-slate-200 hover:text-white hover:translate-x-1 transition-all inline-flex items-center gap-1.5"
                >
                  <span className="text-[#F4B942] text-[10px]">▸</span>
                  <span>Register Account</span>
                </Link>
              </li>
              <li>
                <Link
                  to="/my-feedback"
                  className="text-slate-200 hover:text-white hover:translate-x-1 transition-all inline-flex items-center gap-1.5"
                >
                  <span className="text-[#F4B942] text-[10px]">▸</span>
                  <span>Track Feedback</span>
                </Link>
              </li>
              <li>
                <a
                  href="https://laluanmutiara.mymrt.com.my/"
                  target="_blank"
                  rel="noopener noreferrer"
                  className="text-slate-300 hover:text-[#F4B942] transition-colors inline-flex items-center gap-1"
                >
                  <span>Official MRT Corp</span>
                  <ArrowUpRight size={12} className="text-[#F4B942]" />
                </a>
              </li>
            </ul>
          </div>

          {/* Column 4: Direct Contact (3 cols) */}
          <div className="lg:col-span-3 space-y-3">
            <h4 className="text-xs font-bold uppercase tracking-wider text-[#F4B942]">
              Contact &amp; Assistance
            </h4>
            <ul className="space-y-3 text-xs sm:text-sm">
              <li className="flex items-start gap-2.5">
                <Phone size={16} className="text-[#F4B942] flex-shrink-0 mt-0.5" />
                <div>
                  <a
                    href="tel:1800886782"
                    className="font-bold text-white hover:text-[#F4B942] transition-colors"
                  >
                    1800-88-6782
                  </a>
                  <p className="text-[11px] text-slate-300">Community Hotline</p>
                </div>
              </li>

              <li className="flex items-start gap-2.5">
                <Mail size={16} className="text-[#F4B942] flex-shrink-0 mt-0.5" />
                <div>
                  <a
                    href="mailto:feedback_pml@mymrt.com.my"
                    className="text-slate-200 hover:text-white transition-colors"
                  >
                    feedback_pml@mymrt.com.my
                  </a>
                  <p className="text-[11px] text-slate-300">General Inquiries</p>
                </div>
              </li>

              <li className="flex items-center gap-2.5">
                <MapPin size={16} className="text-[#F4B942] flex-shrink-0" />
                <span className="text-slate-200 font-medium">Penang, Malaysia</span>
              </li>
            </ul>
          </div>
        </div>
      </div>

      {/* ── Bottom Bar ─────────────────────────────────────────────── */}
      <div className="border-t border-slate-700/80 py-4" style={{ backgroundColor: '#071829' }}>
        <div className="max-w-[1200px] mx-auto px-4 sm:px-6 flex justify-center items-center text-xs text-slate-300">
          <p className="text-center w-full">
            © 2026 Mutiara Line Update. All rights reserved.
          </p>
        </div>
      </div>
    </footer>
  );
}

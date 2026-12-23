/**
 * components/common/SuccessToast.jsx
 *
 * A small pop-up that confirms something worked. It is below the navbar on a laptop
 * and at the bottom of the screen on a phone.
 * It closes by itself, but stays open while the mouse or keyboard focus is on it.
 *
 * Props:
 *   isOpen    {boolean}   - Whether the pop-up is visible
 *   title     {string}    - Short bold message
 *   children  {ReactNode} - More detail below the title
 *   onClose   {function}  - Called when the time is up or the user clicks close
 */
import { useState, useEffect } from 'react';
import { CheckCircle2, X } from 'lucide-react';

const VISIBLE_MS = 8000;

export default function SuccessToast({ isOpen, title, children, onClose }) {
  const [paused, setPaused] = useState(false);

  useEffect(() => {
    if (!isOpen || paused) return;
    const timer = setTimeout(onClose, VISIBLE_MS);
    return () => clearTimeout(timer);
  }, [isOpen, paused, onClose]);

  return (
    // Always on the page, so screen readers notice when the message appears
    <div role="status" className="fixed inset-x-4 bottom-4 sm:bottom-auto sm:top-20 sm:left-auto sm:w-96 z-50">
      {isOpen && (
        <div
          className="flex items-start gap-3 p-4 rounded-lg bg-white border border-emerald-300 shadow-lg transition duration-200 starting:opacity-0 starting:-translate-y-2 motion-reduce:transition-none"
          onMouseEnter={() => setPaused(true)}
          onMouseLeave={() => setPaused(false)}
          onFocus={() => setPaused(true)}
          onBlur={() => setPaused(false)}
        >
          <CheckCircle2 size={22} className="text-emerald-600 flex-shrink-0" aria-hidden="true" />
          <div className="flex-1 text-sm text-gray-700 leading-relaxed">
            <p className="font-bold text-emerald-900">{title}</p>
            {children}
          </div>
          <button
            type="button"
            onClick={onClose}
            className="p-1 -m-1 rounded-lg text-gray-500 hover:text-gray-800 hover:bg-gray-100 transition-colors"
            aria-label="Close notification"
          >
            <X size={18} />
          </button>
        </div>
      )}
    </div>
  );
}

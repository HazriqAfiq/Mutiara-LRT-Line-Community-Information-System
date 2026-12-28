/**
 * components/common/FeedbackTimeline.jsx
 *
 * Shows the three feedback statuses using the saved status history.
 * A status is only ticked when the history has a record of it, so a status
 * the admin skipped is shown as skipped.
 *
 * Props:
 *   status           {string}  - 'pending' | 'in_progress' | 'resolved'
 *   createdAt        {string}  - When the feedback was submitted
 *   statusHistories  {Array}   - Records with to_status and changed_at, oldest first
 */
import { Check, Minus } from 'lucide-react';
import { formatDate } from '../../utils/dateUtils';

const STAGES = [
  {
    key: 'pending',
    title: 'Pending Review',
    description: 'Received and waiting for review',
    dateLabel: 'Received',
  },
  {
    key: 'in_progress',
    title: 'In Progress',
    description: 'The project team is working on it',
    dateLabel: 'Started',
  },
  {
    key: 'resolved',
    title: 'Resolved',
    description: 'The project team has closed this case',
    dateLabel: 'Resolved',
  },
];

const CARD_STYLES = {
  current: 'bg-teal-50/50 border-teal-400 ring-2 ring-teal-400/20 shadow-sm',
  done: 'bg-emerald-50/30 border-emerald-300',
  skipped: 'bg-white border-dashed border-gray-300',
  upcoming: 'bg-gray-50 border-gray-200',
};

const MARKER_STYLES = {
  current: 'bg-teal-600 text-white font-extrabold shadow-sm',
  done: 'bg-emerald-600 text-white',
  skipped: 'bg-gray-200 text-gray-600',
  upcoming: 'bg-gray-200 text-gray-600',
};

function describeStage(stage, index, currentIndex, createdAt, statusHistories) {
  const records = statusHistories.filter((record) => record.to_status === stage.key);
  const lastDate = records[records.length - 1]?.changed_at;

  if (index > currentIndex) {
    // The admin moved the feedback back to an earlier status
    const note = lastDate ? `Reopened. Last ${stage.title.toLowerCase()}: ${formatDate(lastDate)}` : 'Not started';
    return { state: 'upcoming', note };
  }

  if (stage.key === 'pending') {
    const returned = index === currentIndex && records.length > 1;
    return {
      state: index === currentIndex ? 'current' : 'done',
      note: returned ? `Returned to pending: ${formatDate(lastDate)}` : `Received: ${formatDate(createdAt)}`,
    };
  }

  if (index === currentIndex) {
    return { state: 'current', note: lastDate ? `${stage.dateLabel}: ${formatDate(lastDate)}` : 'Date not recorded' };
  }

  return lastDate
    ? { state: 'done', note: `${stage.dateLabel}: ${formatDate(lastDate)}` }
    : { state: 'skipped', note: 'Skipped' };
}

export default function FeedbackTimeline({ status = 'pending', createdAt, statusHistories = [] }) {
  const currentIndex = Math.max(0, STAGES.findIndex((stage) => stage.key === status));

  return (
    <div className="py-4">
      <ol className="grid grid-cols-1 md:grid-cols-3 gap-6">
        {STAGES.map((stage, index) => {
          const { state, note } = describeStage(stage, index, currentIndex, createdAt, statusHistories);

          return (
            <li
              key={stage.key}
              data-state={state}
              aria-current={state === 'current' ? 'step' : undefined}
              className={`rounded-2xl p-4 border ${CARD_STYLES[state]}`}
            >
              <div className="flex items-center gap-3 mb-2">
                <div
                  className={`w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs ${MARKER_STYLES[state]}`}
                >
                  {state === 'done' && <Check size={14} aria-label="Done" />}
                  {state === 'skipped' && <Minus size={14} aria-hidden="true" />}
                  {(state === 'current' || state === 'upcoming') && index + 1}
                </div>

                <div>
                  <h4 className="text-sm font-bold text-gray-900 leading-tight">{stage.title}</h4>
                  {state === 'current' && (
                    <span className="text-xs font-semibold text-teal-800">Current status</span>
                  )}
                </div>
              </div>

              {state !== 'skipped' && (
                <p className="text-xs text-gray-600 leading-relaxed mb-2">{stage.description}</p>
              )}

              <p className="text-xs text-gray-600 pt-2 border-t border-gray-100">{note}</p>
            </li>
          );
        })}
      </ol>
    </div>
  );
}

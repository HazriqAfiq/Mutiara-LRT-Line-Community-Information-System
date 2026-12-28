/**
 * utils/feedbackDraft.js
 *
 * Keeps the text of an unsent feedback form when the session ends or a request fails.
 * It uses sessionStorage, so it stays in this tab and goes away when the tab is closed.
 * The draft belongs to one account. Photos are never stored here.
 */
const KEY = 'mutiara_feedback_draft';

/** @param {{ userId: number, feedbackType: string, formData: object, hadPhoto: boolean, attempt: object, unconfirmed?: boolean }} draft */
export function saveFeedbackDraft(draft) {
  try {
    sessionStorage.setItem(KEY, JSON.stringify(draft));
  } catch {
    // Storage can be full or turned off. The form still works without a draft.
  }
}

export function clearFeedbackDraft() {
  try {
    sessionStorage.removeItem(KEY);
  } catch {
    // Nothing to clear when storage is turned off
  }
}

/** The draft of this account. A draft left by another account is deleted. */
export function loadFeedbackDraft(userId) {
  try {
    const draft = JSON.parse(sessionStorage.getItem(KEY));
    if (!draft) return null;
    if (userId && draft.userId === userId) return draft;
  } catch {
    // Not readable, so remove it below
  }
  clearFeedbackDraft();
  return null;
}

export function hasFeedbackDraft() {
  try {
    return sessionStorage.getItem(KEY) !== null;
  } catch {
    return false;
  }
}

/**
 * utils/feedbackDraft.js
 *
 * Keeps the text of an unsent form for one account until the tab is closed.
 * Never store photos here.
 */
const KEY = 'mutiara_feedback_draft';

/** @param {{ userId: number, feedbackType: string, formData: object, hadPhoto: boolean, attempt: object, unconfirmed?: boolean }} draft */
export function saveFeedbackDraft(draft) {
  try {
    sessionStorage.setItem(KEY, JSON.stringify(draft));
  } catch {
    // Storage is full or turned off
  }
}

export function clearFeedbackDraft() {
  try {
    sessionStorage.removeItem(KEY);
  } catch {
    // Storage is turned off
  }
}

/** Returns this account's draft and deletes one left by another account. */
export function loadFeedbackDraft(userId) {
  try {
    const draft = JSON.parse(sessionStorage.getItem(KEY));
    if (!draft) return null;
    if (userId && draft.userId === userId) return draft;
  } catch {
    // Unreadable drafts are removed below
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

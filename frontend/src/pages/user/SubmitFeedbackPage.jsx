/**
 * pages/user/SubmitFeedbackPage.jsx
 * Route: /feedback/new
 *
 * Resident & Commuter Community Feedback Submission Form.
 * Features:
 *   - Complaint title (max 150 chars with counter)
 *   - Category selection (Construction Noise, Road Access, etc.)
 *   - Affected Penang location with quick selector and custom entry
 *   - Full description (min 20 chars, max 2000 chars with counter)
 *   - Optional image attachment with client preview & size validation (<= 5MB)
 *   - Validates all fields inline
 *   - Generates unique sequential reference number (FB-XXXX)
 *   - On success: navigates to /my-feedback/:id with success notification
 *   - Keeps the text when the session ends or the request fails (see utils/feedbackDraft.js)
 */
import { useState, useRef } from 'react';
import { flushSync } from 'react-dom';
import { Navigate, useNavigate, Link } from 'react-router-dom';
import {
  Send,
  UploadCloud,
  X,
  AlertCircle,
  MapPin,
  FileText,
  Info,
  Building2,
  ChevronDown,
  Store,
} from 'lucide-react';
import { useAuth } from '../../context/AuthContext';
import {
  reportBusinessDisruption,
  reportComplaint,
} from '../../services/feedbackService';
import { saveFeedbackDraft, loadFeedbackDraft, clearFeedbackDraft } from '../../utils/feedbackDraft';
import PageHeader from '../../components/common/PageHeader';

const COMPLAINT_CATEGORIES = [
  'Construction Noise',
  'Dust & Air Quality',
  'Pedestrian Safety & Crossings',
  'Traffic Disruption & Road Access',
  'Ground Vibration & Shaking',
  'General Resident Concern',
];

const BUSINESS_DISRUPTION_TYPES = [
  'Customer Entrance Blocked / Inaccessible',
  'Delivery & Loading Bay Obstructed',
  'Severe Drop in Customer Foot Traffic',
  'Utility Disruption (Water / Power / Telecom)',
  'Structural Wall Vibration / Cracks in Commercial Shoplot',
  'Customer Parking Space Loss',
  'Other Business Operation Impact',
];

const PENANG_LOCATION_SUGGESTIONS = [
  'George Town (Lebuh Farquhar / Station Site)',
  'George Town (Komtar / Jalan Dr Lim Chwee Leong)',
  'George Town (Jalan Penang / Chulia St)',
  'Jelutong (Near Jelutong Market)',
  'Jelutong (Expressway Alignment)',
  'Gelugor / USM Corridor',
  'Bayan Baru (Jalan Utama / Sunway Carnival)',
  'Bayan Lepas (Free Trade Zone)',
  'Bayan Lepas (Airport Access Link)',
];

// Safari ignores padding and height on a dropdown unless its own style is turned off
const SELECT_CLASS = 'appearance-none pr-10 h-[46px] text-ellipsis cursor-pointer';

function SelectArrow() {
  return (
    <ChevronDown
      size={16}
      aria-hidden="true"
      className="absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500"
    />
  );
}

const FIELD_IDS = {
  title: 'fb-title',
  businessName: 'fb-businessName',
  disruptionType: 'fb-disruptionType',
  complaintCategory: 'fb-complaintCategory',
  location: 'fb-location',
  description: 'fb-description',
  image: 'file-upload',
};

function focusFirstError(fieldErrors) {
  const field = Object.keys(FIELD_IDS).find((key) => fieldErrors[key]);
  // The remove button replaces the file input while a photo is selected
  const element = field && (document.getElementById(FIELD_IDS[field]) || document.getElementById('fb-remove-photo'));
  if (!element) return;
  element.scrollIntoView({ block: 'center' });
  element.focus({ preventScroll: true });
}

const EMPTY_FORM = {
  title: '',
  complaintCategory: '',
  businessName: '',
  disruptionType: '',
  location: '',
  description: '',
};

function newSubmissionId() {
  return `${Date.now().toString(36)}-${Math.random().toString(36).slice(2)}`;
}

function getErrorMessage(err) {
  if (!err.response) {
    return 'We could not confirm that your feedback was saved. Your form is still here. Check My Feedback before you send it again.';
  }
  if (err.response.status >= 500 && !err.response.data?.errors) {
    return 'Something went wrong on our side. Your form is still here, so please try again in a moment.';
  }
  return err.userMessage || err.response.data?.message || 'Failed to submit feedback. Please try again.';
}

export default function SubmitFeedbackPage() {
  const { user } = useAuth();
  const navigate = useNavigate();
  const isBusinessOwner = user?.communityType === 'Business Owner';

  const [draft] = useState(() => loadFeedbackDraft(user?.id));
  const [showDraftNotice, setShowDraftNotice] = useState(Boolean(draft));

  // Mode: 'complaint' (ConstructionComplaint) or 'business' (BusinessFeedback)
  const [feedbackType, setFeedbackType] = useState(
    draft?.feedbackType === 'business' && isBusinessOwner ? 'business' : 'complaint'
  );

  const [formData, setFormData] = useState({ ...EMPTY_FORM, ...draft?.formData });

  // The id only changes with the content, so the API can recognise a retry
  const attempt = useRef(draft?.attempt || null);

  const [imageFile, setImageFile]     = useState(null);
  const [imagePreview, setImagePreview] = useState(null);
  const [rejectedPhoto, setRejectedPhoto] = useState(null);
  const [errors, setErrors]           = useState({});
  const [submitting, setSubmitting]   = useState(false);
  const [generalError, setGeneralError] = useState(null);
  const [unconfirmed, setUnconfirmed] = useState(false);
  const generalErrorRef = useRef(null);
  const sending = useRef(false); // State updates too late to stop fast clicks

  // Handle image upload and validation (SupportingPhoto.uploadPhoto)
  const handleImageChange = (e) => {
    const file = e.target.files?.[0];
    if (!file) return;

    let problem = null;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
      problem = `"${file.name}" was not added. Only JPG, PNG or WebP photos are allowed.`;
    } else if (file.size > 5 * 1024 * 1024) {
      problem = `"${file.name}" was not added because it is larger than 5 MB.`;
    }

    setRejectedPhoto(problem);
    if (problem) {
      e.target.value = ''; // Lets the user pick the same file again
      setErrors((prev) => ({ ...prev, image: problem }));
      return;
    }

    setErrors((prev) => ({ ...prev, image: null }));
    setImageFile(file);

    // Create local preview URL
    const previewUrl = URL.createObjectURL(file);
    setImagePreview(previewUrl);
  };

  // SupportingPhoto.removePhoto
  const removeImage = () => {
    if (imagePreview) {
      URL.revokeObjectURL(imagePreview);
    }
    setImageFile(null);
    setImagePreview(null);
    setRejectedPhoto(null);
    setErrors((prev) => ({ ...prev, image: null }));
  };

  const clearForm = () => {
    clearFeedbackDraft();
    attempt.current = null;
    setShowDraftNotice(false);
    setFeedbackType('complaint');
    setFormData(EMPTY_FORM);
    setGeneralError(null);
    setUnconfirmed(false);
    removeImage();
    setErrors({});
    document.getElementById('fb-type')?.focus();
  };

  const validate = () => {
    const newErrors = {};

    // Title: Required, max 150 chars
    if (!formData.title.trim()) {
      newErrors.title = 'Title is required.';
    } else if (formData.title.trim().length > 150) {
      newErrors.title = 'Title cannot exceed 150 characters.';
    }

    if (feedbackType === 'complaint') {
      if (!formData.complaintCategory) {
        newErrors.complaintCategory = 'Please select a complaint category.';
      }
    } else {
      if (!formData.businessName.trim()) {
        newErrors.businessName = 'Business name is required for commercial disruption reports.';
      }
      if (!formData.disruptionType) {
        newErrors.disruptionType = 'Please select the type of business disruption.';
      }
    }

    // Location: Required
    if (!formData.location.trim()) {
      newErrors.location = 'Affected location is required.';
    }

    // Description: Required, min 20 chars, max 2000 chars
    if (!formData.description.trim()) {
      newErrors.description = 'Please provide a detailed description.';
    } else if (formData.description.trim().length < 20) {
      newErrors.description = `Description is too short (${formData.description.trim().length}/20 characters minimum). Please provide more context.`;
    } else if (formData.description.trim().length > 2000) {
      newErrors.description = 'Description cannot exceed 2000 characters.';
    }

    if (rejectedPhoto) {
      newErrors.image = rejectedPhoto;
    }

    setErrors(newErrors);
    focusFirstError(newErrors);
    return Object.keys(newErrors).length === 0;
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (sending.current) return;
    setGeneralError(null);
    setUnconfirmed(false);

    if (!validate()) return;

    const content = JSON.stringify([
      feedbackType,
      formData,
      imageFile && [imageFile.name, imageFile.size, imageFile.lastModified],
    ]);
    if (attempt.current?.content !== content) {
      attempt.current = { id: newSubmissionId(), content };
    }
    const submissionId = attempt.current.id;

    // An ended session closes this page, so save the text before sending
    const unsent = {
      userId: user.id,
      feedbackType,
      formData,
      hadPhoto: Boolean(imageFile),
      attempt: attempt.current,
    };
    saveFeedbackDraft(unsent);

    sending.current = true;
    setSubmitting(true);
    try {
      let response;

      if (feedbackType === 'business') {
        // Calls UML specialized method: BusinessFeedback.reportBusinessDisruption()
        response = await reportBusinessDisruption({
          title: formData.title,
          businessName: formData.businessName,
          disruptionType: formData.disruptionType,
          location: formData.location,
          description: formData.description,
          attachment: imageFile || null,
          submissionId,
          accountId: user.id,
        });
      } else {
        // Calls UML specialized method: ConstructionComplaint.reportComplaint()
        response = await reportComplaint({
          title: formData.title,
          complaintCategory: formData.complaintCategory,
          location: formData.location,
          description: formData.description,
          attachment: imageFile || null,
          submissionId,
          accountId: user.id,
        });
      }

      const newFeedback = response.data;
      clearFeedbackDraft();

      // Navigate to feedback details page with success alert state
      navigate(`/my-feedback/${newFeedback.id}`, {
        replace: true,
        state: {
          submittedSuccess: true,
          referenceNumber: newFeedback.reference_number,
        },
      });
    } catch (err) {
      console.error('Submission failed:', err);
      if (!err.response) {
        setUnconfirmed(true);
        saveFeedbackDraft({ ...unsent, unconfirmed: true });
      }
      const { attachment, ...fieldErrors } = err.response?.data?.errors || {};
      const serverErrors = Object.fromEntries(
        Object.entries(fieldErrors).map(([field, messages]) => [field, messages[0]])
      );
      if (attachment) serverErrors.image = attachment[0];
      setErrors((prev) => ({ ...prev, ...serverErrors }));
      focusFirstError(serverErrors);
      flushSync(() => setGeneralError(getErrorMessage(err)));
      // Field errors have already moved the user to the field
      if (Object.keys(serverErrors).length === 0) {
        generalErrorRef.current?.scrollIntoView({ block: 'center' });
      }
    } finally {
      sending.current = false;
      setSubmitting(false);
    }
  };

  if (user?.role === 'admin') return <Navigate to="/admin/feedback" replace />;

  return (
    <div className="min-h-screen pb-16">
      <PageHeader
        title="Submit Community Feedback"
        subtitle="Report noise, dust, safety concerns, or traffic access issues along the Mutiara LRT alignment."
      />

      <div className="container max-w-3xl mt-8">
        <div className="card bg-white p-6 sm:p-8 rounded-lg border border-gray-200 shadow-sm">
          {/* Community grievance notice */}
          <div
            className="mb-6 p-4 rounded-md border flex items-start gap-3 bg-[#EEF2F7] border-gray-200"
          >
            <Info size={18} className="text-[#16A6A1] mt-0.5 flex-shrink-0" />
            <div className="text-xs text-gray-700 leading-relaxed">
              <p className="font-bold text-[#12375B]">What to include</p>
              <p>
                Say where and when the problem happens so the project team can check it.
              </p>
            </div>
          </div>

          {showDraftNotice && (
            <div
              role="status"
              className="mb-6 p-4 rounded-md border border-blue-200 bg-blue-50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-sm text-blue-900"
            >
              <p>
                Your earlier text is back.{' '}
                {draft.unconfirmed
                  ? 'We could not confirm that it was sent, so check My Feedback first.'
                  : 'It has not been sent yet.'}
                {draft.hadPhoto && ' Please choose your photo again.'}
              </p>
              <button type="button" onClick={clearForm} className="btn btn-outline btn-sm flex-shrink-0">
                Clear form
              </button>
            </div>
          )}

          {/* Feedback Type Dropdown Selector */}
          <div className="mb-6">
            <label
              htmlFor="fb-type"
              className="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5"
            >
              Feedback Type <span className="text-red-500">*</span>
            </label>
            <div className="relative">
              <Building2
                size={16}
                className="absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none text-gray-400"
              />
              <select
                id="fb-type"
                value={feedbackType}
                onChange={(e) => {
                  setFeedbackType(e.target.value);
                  setErrors((prev) => ({ ...prev, complaintCategory: null, businessName: null, disruptionType: null }));
                }}
                className={`form-select pl-10 ${SELECT_CLASS}`}
              >
                <option value="complaint">
                  Community Complaint (Residents, Commuters & Pedestrians)
                </option>
                {isBusinessOwner && (
                  <option value="business">
                    Commercial Business Disruption (Shopkeepers, SMEs & Logistics)
                  </option>
                )}
              </select>
              <SelectArrow />
            </div>
            <p className="mt-1 text-xs text-gray-600">
              {feedbackType === 'complaint'
                ? 'For construction noise, dust, walkway detour safety, vibrations, and traffic disruptions.'
                : 'For commercial shoplots experiencing customer access blockage, loading bay closures, or utility interruptions.'}
            </p>
          </div>

          <form onSubmit={handleSubmit} className="space-y-6" noValidate>
            {/* Complaint / Disruption Title */}
            <div>
              <div className="flex items-center justify-between mb-1">
                <label
                  htmlFor="fb-title"
                  className="block text-xs font-bold uppercase tracking-wider text-gray-700"
                >
                  {feedbackType === 'business' ? 'Disruption Title' : 'Complaint Title'}{' '}
                  <span className="text-red-500">*</span>
                </label>
                <span className="text-xs text-gray-600">
                  {formData.title.length}/150
                </span>
              </div>
              <div className="relative">
                <FileText
                  size={16}
                  className="absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-400"
                />
                <input
                  id="fb-title"
                  aria-invalid={Boolean(errors.title)}
                  aria-describedby={errors.title ? 'fb-title-error' : undefined}
                  type="text"
                  maxLength={150}
                  value={formData.title}
                  onChange={(e) => {
                    setFormData({ ...formData, title: e.target.value });
                    if (errors.title) setErrors({ ...errors, title: null });
                  }}
                  className={`form-input pl-9 ${errors.title ? 'border-red-500 ring-1 ring-red-500' : ''}`}
                  placeholder={
                    feedbackType === 'business'
                      ? 'e.g. Hoardings completely blocking restaurant customer entrance and delivery bay'
                      : 'e.g. Excessive piling noise after 10 PM near Jalan Penang'
                  }
                />
              </div>
              {errors.title && (
                <p id="fb-title-error" className="mt-1 text-xs text-red-600 font-medium">{errors.title}</p>
              )}
            </div>

            {/* Specialized Subclass Fields: BusinessFeedback vs ConstructionComplaint */}
            {feedbackType === 'business' ? (
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-xl bg-blue-50/50 border border-blue-100">
                {/* Business Name */}
                <div>
                  <label
                    htmlFor="fb-businessName"
                    className="block text-xs font-bold uppercase tracking-wider text-blue-900 mb-1"
                  >
                    Business / Commercial Name <span className="text-red-500">*</span>
                  </label>
                  <div className="relative">
                    <Store
                      size={16}
                      className="absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none text-blue-400"
                    />
                    <input
                      id="fb-businessName"
                      aria-invalid={Boolean(errors.businessName)}
                      aria-describedby={errors.businessName ? 'fb-businessName-error' : undefined}
                      type="text"
                      value={formData.businessName}
                      onChange={(e) => {
                        setFormData({ ...formData, businessName: e.target.value });
                        if (errors.businessName) setErrors({ ...errors, businessName: null });
                      }}
                      className={`form-input pl-9 bg-white ${
                        errors.businessName ? 'border-red-500 ring-1 ring-red-500' : 'border-blue-200'
                      }`}
                      placeholder="e.g. Restoran Rasa Sayang / Kedai Emas"
                    />
                  </div>
                  {errors.businessName && (
                    <p id="fb-businessName-error" className="mt-1 text-xs text-red-600 font-medium">{errors.businessName}</p>
                  )}
                </div>

                {/* Disruption Type */}
                <div>
                  <label
                    htmlFor="fb-disruptionType"
                    className="block text-xs font-bold uppercase tracking-wider text-blue-900 mb-1"
                  >
                    Disruption Type <span className="text-red-500">*</span>
                  </label>
                  <div className="relative">
                    <select
                      id="fb-disruptionType"
                      aria-invalid={Boolean(errors.disruptionType)}
                      aria-describedby={errors.disruptionType ? 'fb-disruptionType-error' : undefined}
                      value={formData.disruptionType}
                      onChange={(e) => {
                        setFormData({ ...formData, disruptionType: e.target.value });
                        if (errors.disruptionType) setErrors({ ...errors, disruptionType: null });
                      }}
                      className={`form-select ${SELECT_CLASS} ${
                        errors.disruptionType ? 'border-red-500 ring-1 ring-red-500' : 'border-blue-200'
                      }`}
                    >
                      <option value="">Select disruption type...</option>
                      {BUSINESS_DISRUPTION_TYPES.map((type) => (
                        <option key={type} value={type}>
                          {type}
                        </option>
                      ))}
                    </select>
                    <SelectArrow />
                  </div>
                  {errors.disruptionType && (
                    <p id="fb-disruptionType-error" className="mt-1 text-xs text-red-600 font-medium">{errors.disruptionType}</p>
                  )}
                </div>
              </div>
            ) : (
              <div>
                <label
                  htmlFor="fb-complaintCategory"
                  className="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1"
                >
                  Complaint Category <span className="text-red-500">*</span>
                </label>
                <div className="relative">
                  <select
                    id="fb-complaintCategory"
                    aria-invalid={Boolean(errors.complaintCategory)}
                    aria-describedby={errors.complaintCategory ? 'fb-complaintCategory-error' : undefined}
                    value={formData.complaintCategory}
                    onChange={(e) => {
                      setFormData({ ...formData, complaintCategory: e.target.value });
                      if (errors.complaintCategory) setErrors({ ...errors, complaintCategory: null });
                    }}
                    className={`form-select ${SELECT_CLASS} ${
                      errors.complaintCategory ? 'border-red-500 ring-1 ring-red-500' : ''
                    }`}
                  >
                    <option value="">Select a category...</option>
                    {COMPLAINT_CATEGORIES.map((cat) => (
                      <option key={cat} value={cat}>
                        {cat}
                      </option>
                    ))}
                  </select>
                  <SelectArrow />
                </div>
                {errors.complaintCategory && (
                  <p id="fb-complaintCategory-error" className="mt-1 text-xs text-red-600 font-medium">{errors.complaintCategory}</p>
                )}
              </div>
            )}

            {/* Affected Location */}
            <div>
              <label
                htmlFor="fb-location"
                className="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1"
              >
                Affected Location Along LRT Alignment <span className="text-red-500">*</span>
              </label>
              <div className="relative">
                <MapPin
                  size={16}
                  className="absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-400"
                />
                <input
                  id="fb-location"
                  aria-invalid={Boolean(errors.location)}
                  aria-describedby={errors.location ? 'fb-location-error fb-location-help' : 'fb-location-help'}
                  type="text"
                  list="location-suggestions"
                  value={formData.location}
                  onChange={(e) => {
                    setFormData({ ...formData, location: e.target.value });
                    if (errors.location) setErrors({ ...errors, location: null });
                  }}
                  className={`form-input pl-9 ${errors.location ? 'border-red-500 ring-1 ring-red-500' : ''}`}
                  placeholder="e.g. Lebuh Farquhar / Jalan Penang"
                />
                <datalist id="location-suggestions">
                  {PENANG_LOCATION_SUGGESTIONS.map((loc) => (
                    <option key={loc} value={loc} />
                  ))}
                </datalist>
              </div>
              <p id="fb-location-help" className="mt-1 text-xs text-gray-600">
                Give the road and a nearby building or station so the team can find the place.
              </p>
              {errors.location && (
                <p id="fb-location-error" className="mt-1 text-xs text-red-600 font-medium">{errors.location}</p>
              )}
            </div>

            {/* Description */}
            <div>
              <div className="flex items-center justify-between mb-1">
                <label
                  htmlFor="fb-description"
                  className="block text-xs font-bold uppercase tracking-wider text-gray-700"
                >
                  {feedbackType === 'business' ? 'Disruption Description' : 'Complaint Description'}{' '}
                  <span className="text-red-500">*</span>
                </label>
                <span className="text-xs text-gray-600">
                  {formData.description.length}/2000 (min 20)
                </span>
              </div>
              <textarea
                id="fb-description"
                aria-invalid={Boolean(errors.description)}
                aria-describedby={errors.description ? 'fb-description-error' : undefined}
                rows={5}
                maxLength={2000}
                value={formData.description}
                onChange={(e) => {
                  setFormData({ ...formData, description: e.target.value });
                  if (errors.description) setErrors({ ...errors, description: null });
                }}
                className={`form-input resize-y ${errors.description ? 'border-red-500 ring-1 ring-red-500' : ''}`}
                placeholder="Describe the issue in detail. Include dates, times, affected property or driveway, and any prior communication with site workers..."
              />
              {errors.description && (
                <p id="fb-description-error" className="mt-1 text-xs text-red-600 font-medium">{errors.description}</p>
              )}
            </div>

            {/* Supporting Image Upload */}
            <div>
              <label
                htmlFor="file-upload"
                className="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1"
              >
                Supporting Photo{' '}
                <span className="font-normal normal-case tracking-normal text-gray-600">(optional)</span>
              </label>

              {!imagePreview ? (
                <div className="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-dashed border-gray-300 rounded-xl hover:border-teal-400 has-[:focus-visible]:border-teal-600 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-teal-600 has-[:focus-visible]:ring-offset-2 transition-colors bg-gray-50/50">
                  <div className="space-y-1 text-center">
                    <UploadCloud className="mx-auto h-10 w-10 text-gray-400" />
                    <div className="flex justify-center text-xs text-gray-600">
                      <label
                        htmlFor="file-upload"
                        className="relative cursor-pointer font-bold text-teal-700 hover:text-teal-800 focus-within:underline"
                      >
                        <span>Upload an image</span>
                        <input
                          id="file-upload"
                          name="file-upload"
                          type="file"
                          accept="image/jpeg,image/png,image/webp"
                          className="sr-only"
                          onChange={handleImageChange}
                          aria-invalid={Boolean(errors.image)}
                          aria-describedby={errors.image ? 'fb-image-error' : undefined}
                        />
                      </label>
                    </div>
                    <p className="text-xs text-gray-600">
                      PNG, JPG, WebP up to 5 MB
                    </p>
                  </div>
                </div>
              ) : (
                <div className="mt-2 p-3 bg-gray-50 rounded-xl border border-gray-200 flex items-center justify-between">
                  <div className="flex items-center gap-3">
                    <img
                      src={imagePreview}
                      alt="Upload Preview"
                      className="w-16 h-16 object-cover rounded-lg border border-gray-200 shadow-sm"
                    />
                    <div>
                      <p className="text-xs font-bold text-gray-800 truncate max-w-xs">
                        {imageFile?.name || 'Uploaded photo'}
                      </p>
                      <p className="text-xs text-gray-500">
                        {(imageFile?.size / (1024 * 1024)).toFixed(2)} MB
                      </p>
                    </div>
                  </div>

                  <button
                    type="button"
                    onClick={removeImage}
                    className="p-1.5 rounded-lg text-red-500 hover:bg-red-50 transition-colors"
                    id="fb-remove-photo"
                    aria-label="Remove photo"
                    title="Remove photo"
                  >
                    <X size={18} />
                  </button>
                </div>
              )}

              {errors.image && (
                <p id="fb-image-error" className="mt-1 text-xs text-red-600 font-medium">{errors.image}</p>
              )}
              {rejectedPhoto && (
                <button
                  type="button"
                  onClick={() => {
                    removeImage();
                    document.getElementById(FIELD_IDS.image)?.focus();
                  }}
                  className="mt-1 py-1 text-xs font-semibold text-teal-800 underline underline-offset-2 hover:text-teal-900"
                >
                  Continue without a photo
                </button>
              )}
            </div>

            {generalError && (
              <div
                ref={generalErrorRef}
                role="alert"
                className="p-3 rounded-md bg-red-50 border border-red-200 text-xs text-red-700 font-medium flex items-center gap-2"
              >
                <AlertCircle size={14} className="flex-shrink-0" />
                <span>
                  {generalError}
                  {unconfirmed && (
                    <>
                      {' '}
                      <a href="/my-feedback" target="_blank" rel="noopener" className="font-bold underline">
                        Open My Feedback in a new tab
                      </a>
                    </>
                  )}
                </span>
              </div>
            )}

            {/* Action Buttons */}
            <div className="pt-4 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
              <Link to="/my-feedback" onClick={clearFeedbackDraft} className="btn btn-ghost text-xs text-gray-500 hover:text-gray-800">
                Cancel
              </Link>

              <button
                type="submit"
                disabled={submitting}
                className="btn btn-primary px-6 py-2.5 flex items-center gap-2 font-bold shadow-md"
              >
                {submitting ? (
                  <>
                    <span className="w-4 h-4 border-2 border-white/40 border-t-white rounded-full animate-spin" />
                    Submitting feedback...
                  </>
                ) : (
                  <>
                    <Send size={16} />
                    {feedbackType === 'business' ? 'Submit Report' : 'Submit Complaint'}
                  </>
                )}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  );
}

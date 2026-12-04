<template>
  <!-- offerOnly: rendered off-screen by Match Studio just to build the sales offer PDF; no page UI. -->
  <template v-if="!offerOnly">
  <div
    class="dashboard-main-body-inner property-show-inner"
    :class="{
      'property-show-inner--mobile': isMobileViewport,
      'has-mobile-action-dock': isMobileViewport && !onlyShow,
    }"
  >
    <div
      class="property-show-row ps-page"
      :class="{ 'ps-page--mobile': isMobileViewport }"
    >
      <!-- One page scroll. Gallery full-width; Property Action sits under small images. -->
      <div class="ps-shell" :class="{ 'ps-shell--mobile': isMobileViewport }">
      <!-- Desktop gallery: hero left | small images right (same columns as content below) -->
      <div class="ps-gallery-band property-gallery property-gallery--desktop" v-if="property && property.gallery_images && !isMobileViewport">
        <div
          class="gallery-container"
          :class="{
            'is-single': property.gallery_images.length === 1,
            'is-side-only-tall': property.gallery_images.length > 1 && property.gallery_images.length <= 3,
          }"
        >
          <div class="main-image-section" @click="openLightbox(galleryMainIndex)">
            <img :src="getMainGalleryImage()" alt="Property main image" class="main-image" />

            <div v-if="desktopGalleryBadges.length" class="gallery-badges">
              <span
                v-for="badge in desktopGalleryBadges"
                :key="badge"
                class="gallery-badge"
              >{{ badge }}</span>
            </div>

            <button
              v-if="property.gallery_images.length > 1"
              type="button"
              class="gallery-nav-btn gallery-nav-btn--prev"
              aria-label="Previous photo"
              @click.stop="prevMainGalleryImage"
            >
              <i class="ri-arrow-left-s-line"></i>
            </button>
            <button
              v-if="property.gallery_images.length > 1"
              type="button"
              class="gallery-nav-btn gallery-nav-btn--next"
              aria-label="Next photo"
              @click.stop="nextMainGalleryImage"
            >
              <i class="ri-arrow-right-s-line"></i>
            </button>

            <div
              class="image-overlay image-overlay-right"
              v-if="property?.drive_link"
              @click.stop="openDriveLink"
            >
              <i class="fab fa-google-drive"></i>
              <span>GOOGLE DRIVE</span>
            </div>
          </div>

          <div class="side-gallery" v-if="property.gallery_images.length > 1">
            <div
              class="side-gallery__tall"
              :style="{ gridTemplateColumns: `repeat(${Math.min(getGalleryTallTiles().length, 2)}, minmax(0, 1fr))` }"
            >
              <div
                v-for="tile in getGalleryTallTiles()"
                :key="'tall-' + tile.index"
                class="side-image side-image--tall"
                @click="openLightbox(tile.index)"
              >
                <img :src="getImageUrl(tile.image.image_url_final)" alt="Property thumbnail" />
              </div>
            </div>

            <div
              class="side-gallery__small"
              v-if="getGallerySmallTiles().length"
              :style="{ gridTemplateColumns: `repeat(${getGallerySmallTiles().length}, minmax(0, 1fr))` }"
            >
              <div
                v-for="tile in getGallerySmallTiles()"
                :key="'small-' + tile.index"
                class="side-image side-image--small"
                :class="{ 'has-view-all': tile.moreCount > 0 }"
                @click="tile.moreCount > 0 ? openLightbox(0) : openLightbox(tile.index)"
              >
                <img :src="getImageUrl(tile.image.image_url_final)" alt="Property thumbnail" />
                <div v-if="tile.moreCount > 0" class="view-all-overlay">
                  <div class="view-all-content">
                    <span>+{{ tile.moreCount }}</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="ps-layout" :class="{ 'ps-layout--mobile': isMobileViewport }">
        <!-- Main Content (under hero) -->
        <div class="ps-main">
            <!-- Mobile gallery + hero (Bayut-style) -->
            <div v-if="property && property.gallery_images && isMobileViewport" class="ps-mobile-hero">
              <MobilePropertyGallery
                :images="property.gallery_images"
                :get-image-url="getImageUrl"
                :badges="[]"
                @open="openLightbox"
              />
            </div>

            <div v-if="isMobileViewport && property" class="pf-page">
              <section class="pf-card pf-card--hero" :class="{ 'pf-card--overlap': property.gallery_images && property.gallery_images.length }">
                <div class="pf-price-row">
                  <p class="pf-price">
                    <span>{{ formatPrice(property.price) }} AED</span>
                    <span v-if="rentPriceMeta" class="pf-price__period">{{ rentPriceMeta.period }}</span>
                  </p>
                  <div class="pf-status-badges" v-if="mobileStatusBadges.length">
                    <span
                      v-for="badge in mobileStatusBadges"
                      :key="badge.label"
                      class="pf-status-badge"
                      :class="badge.tone"
                    >{{ badge.label }}</span>
                  </div>
                </div>
                <p v-if="rentPriceMeta" class="pf-price__equiv">{{ rentPriceMeta.monthly }}</p>
                <h2 v-if="mobileListingTitle" class="pf-title">{{ mobileListingTitle }}</h2>
                <p v-if="mobileLocationLabel" class="pf-location">
                  <i class="ri-map-pin-line" aria-hidden="true"></i>
                  <span>{{ mobileLocationLabel }}</span>
                </p>
              </section>

              <section v-if="mobileShowsUnitNumber || mobileShowsOwnerInfo" class="pf-card">
                <h3 class="pf-card__title">Unit &amp; Owner</h3>
                <div class="pf-rows pf-rows--plain">
                  <div v-if="mobileShowsUnitNumber" class="pf-row">
                    <span class="pf-row__label">Unit Number:</span>
                    <span class="pf-row__value">{{ getUnitNumber() }}</span>
                  </div>
                  <div v-if="mobileShowsOwnerInfo" class="pf-row" style="cursor: pointer;" @click.stop="openOwnerDetailsModal">
                    <span class="pf-row__label">Owner:</span>
                    <span class="pf-row__value pf-row__value--link">View Owner Info</span>
                  </div>
                </div>
              </section>

              <section v-if="mobileDetailRows.length" class="pf-card">
                <h3 class="pf-card__title">Property Details</h3>
                <div class="pf-rows pf-rows--plain">
                  <div v-for="row in mobileDetailRows" :key="row.label" class="pf-row">
                    <span class="pf-row__label">{{ row.label }}:</span>
                    <span class="pf-row__value">{{ row.value }}</span>
                  </div>
                </div>
              </section>

              <section v-if="hasAdditionalFeatures" class="pf-card">
                <h3 class="pf-card__title">Features</h3>
                <div class="pf-features">
                  <span v-for="feature in additionalFeaturesList" :key="feature" class="pf-feature-pill">
                    {{ feature }}
                  </span>
                </div>
              </section>

              <section v-if="property.floor_plans && property.floor_plans.length" class="pf-card pf-card--floor">
                <h3 class="pf-card__title">Floor Plans</h3>
                <div class="pf-plans">
                  <button
                    v-for="(plan, idx) in property.floor_plans"
                    :key="plan.id || idx"
                    type="button"
                    class="pf-plan"
                    @click="openFloorPlanSlider(idx)"
                  >
                    <div class="pf-plan__media">
                      <img v-if="plan.image_url" :src="plan.image_url" alt="" />
                      <div v-else class="pf-plan__placeholder">
                        <i class="ri-layout-grid-line"></i>
                      </div>
                    </div>
                    <div class="pf-plan__foot">
                      <span>{{ plan.name || 'Floor plan ' + (idx + 1) }}</span>
                      <i class="ri-expand-diagonal-line" aria-hidden="true"></i>
                    </div>
                  </button>
                </div>
              </section>

              <section v-if="hasPaymentDetails" class="pf-card pf-card--payment">
                <div class="pf-section-banner">
                  <h3 class="pf-card__title">Payment Details</h3>
                </div>
                <div class="pf-scroll">
                  <PaymentDetailsSection :listing="property" />
                </div>
              </section>

              <section v-if="property.drive_link" class="pf-card">
                <button type="button" class="pf-drive-btn" @click="openDriveLink">
                  <i class="fab fa-google-drive"></i>
                  <span>Open Drive folder</span>
                </button>
              </section>
            </div>

           <!-- Rejected listing the agent has set inactive: show that instead of the rejection reason -->
           <div v-if="hasRejectionReason && !property.is_active" class="rejection-alert-container mb-4">
              <div class="alert alert-danger rejection-alert" role="alert">
                <div class="rejection-alert-header">
                  <i class="ri-eye-off-fill me-2"></i>
                  <strong>This listing is not active</strong>
                </div>
              </div>
            </div>
           <div v-else-if="hasRejectionReason" class="rejection-alert-container mb-4">
              <div class="alert alert-danger rejection-alert" role="alert">
                <div class="rejection-alert-header">
                  <i class="ri-close-circle-fill me-2"></i>
                  <strong>Listing Rejected</strong>
                </div>
                <div class="rejection-alert-body d-flex">
                  <div class="rejection-reason-wrapper">
                    <p class="rejection-reason-label">Reason:</p>
                    <p class="rejection-reason-text">{{ property.rejection_reason }}</p>
                  </div>
                  <div class="rejection-meta" v-if="property.rejected_at">
                    <small class="rejection-date">
                      <i class="ri-calendar-line me-1"></i>
                      {{ formatRejectionDate(property.rejected_at) }}
                    </small>
                  </div>
                </div>
              </div>
            </div>
            <!-- Property Details Section -->
            <div class="property-content " v-if="property">

              <!-- Desktop info card: title / price / specs / features -->
              <section class="ps-card ps-info-card" v-if="!isMobileViewport">
                <div class="ps-info-card__top">
                  <div class="ps-info-card__identity">
                    <p class="ps-info-card__title">{{ desktopListingTitle }}</p>
                    <p v-if="desktopLocationLabel" class="ps-info-card__location">{{ desktopLocationLabel }}</p>
                  </div>
                  <div class="ps-info-card__price-wrap">
                    <p class="ps-info-card__price">
                      {{ formatPrice(property.price) }} AED
                      <span v-if="rentPriceMeta" class="ps-info-card__period">{{ rentPriceMeta.period }}</span>
                    </p>
                    <p v-if="rentPriceMeta" class="ps-info-card__equiv">{{ rentPriceMeta.monthly }}</p>
                  </div>
                </div>

                <div class="ps-info-card__divider" aria-hidden="true"></div>

                <div class="ps-specs-grid">
                  <div class="ps-spec-tile" v-for="tile in desktopSpecTiles" :key="tile.label">
                    <span class="ps-spec-tile__label">{{ tile.label }}</span>
                    <span class="ps-spec-tile__value">{{ tile.value }}</span>
                  </div>
                </div>

                <div class="ps-features" v-if="hasAdditionalFeatures">
                  <p class="ps-card__heading">Features</p>
                  <div class="ps-feature-pills">
                    <span
                      v-for="(feature, index) in additionalFeaturesList"
                      :key="index"
                      class="ps-feature-pill"
                    >{{ feature }}</span>
                  </div>
                </div>
              </section>
          
             

            <!-- Floor Plans Section -->
            <section class="ps-card ps-floor-plans" v-if="!isMobileViewport && property.floor_plans && property.floor_plans.length > 0">
              <p class="ps-card__heading">Floor Plans</p>
              <div class="floor-plans-grid">
                <div
                  v-for="(plan, idx) in property.floor_plans"
                  :key="plan.id || idx"
                  class="floor-plan-card"
                  @click="openFloorPlanSlider(idx)"
                >
                  <div class="floor-plan-card-thumb">
                    <img
                      v-if="plan.image_url"
                      :src="plan.image_url"
                      :alt="plan.name || 'Floor Plan'"
                      loading="lazy"
                    />
                    <div v-else class="floor-plan-card-placeholder">
                      <i class="ri-image-line"></i>
                    </div>
                    <div class="floor-plan-card-overlay">
                      <i class="ri-zoom-in-line"></i>
                    </div>
                  </div>
                  <div class="floor-plan-card-name">{{ plan.name || `Floor Plan ${idx + 1}` }}</div>
                </div>
              </div>
            </section>

            <!-- Payment Details Section (breakdown + assignment costs) -->
            <section class="ps-card ps-payment-card" v-if="!isMobileViewport && hasPaymentDetails">
              <p class="ps-card__heading">Payment Details</p>
              <PaymentDetailsSection :listing="property" />
            </section>

            <!-- Mortgage Information Section -->
            <section class="ps-card" v-if="!isMobileViewport && hasMortgageInfo">
              <p class="ps-card__heading">Mortgage Information</p>
              <div class="ps-specs-grid">
                <div class="ps-spec-tile" v-if="property.mortgage_status">
                  <span class="ps-spec-tile__label">Mortgage Status</span>
                  <span class="ps-spec-tile__value">{{ property.mortgage_status }}</span>
                </div>
                <div class="ps-spec-tile" v-if="property.mortgage_amount">
                  <span class="ps-spec-tile__label">Mortgage Amount</span>
                  <span class="ps-spec-tile__value">AED {{ formatPrice(property.mortgage_amount) }}</span>
                </div>
                <div class="ps-spec-tile" v-if="property.occupancy_status">
                  <span class="ps-spec-tile__label">Occupancy Status</span>
                  <span class="ps-spec-tile__value">{{ property.occupancy_status }}</span>
                </div>
                <div class="ps-spec-tile" v-if="property.rent_amount">
                  <span class="ps-spec-tile__label">Rent Amount</span>
                  <span class="ps-spec-tile__value">AED {{ formatPrice(property.rent_amount) }}</span>
                </div>
                <div class="ps-spec-tile" v-if="property.rent_expiry_date">
                  <span class="ps-spec-tile__label">Rent Expiry Date</span>
                  <span class="ps-spec-tile__value">{{ formatDate(property.rent_expiry_date) }}</span>
                </div>
              </div>
              <p class="ps-notes-text mt-3" v-if="property.mortgage_comment">{{ property.mortgage_comment }}</p>
            </section>

            <!-- Property Documents -->
            <section class="ps-card" v-if="!isMobileViewport && property.additional_documents && property.additional_documents.length > 0 && property.user_permissions?.showDocuments">
              <p class="ps-card__heading">
                <i class="ri-file-text-line me-2"></i>
                Property Documents
              </p>
              <div class="documents-grid">
                <a v-for="doc in property.additional_documents" :key="doc.id"
                   :href="doc.url" target="_blank" rel="noopener" class="document-card">
                  <i class="ri-file-add-line document-icon"></i>
                  <span class="document-name text-truncate">{{ doc.name || 'Document' }}</span>
                  <i class="ri-external-link-line document-action"></i>
                </a>
              </div>
            </section>

            <section v-if="isMobileViewport && property.comment && property.comment.trim()" class="pf-card pf-card--notes">
              <div class="pf-section-banner">
                <h3 class="pf-card__title">Notes</h3>
              </div>
              <div class="pf-notes-body">
                <p class="pf-notes-text">{{ property.comment }}</p>
              </div>
            </section>

            <section class="ps-card ps-notes-card" v-if="!isMobileViewport && property.comment && property.comment.trim()">
              <p class="ps-card__heading">Notes</p>
              <p class="ps-notes-text">{{ property.comment }}</p>
            </section>

            <!-- Mobile comments -->
            <section class="pf-card pf-card--comments comment-container" v-if="isMobileViewport && !onlyShow && property">
              <div class="pf-panel-head">
                <span class="pf-panel-head__icon"><i class="ri-chat-3-line"></i></span>
                <div>
                  <p class="pf-panel-head__title">Comments</p>
                  <p class="pf-panel-head__hint">Add comments for this listing</p>
                </div>
              </div>

              <div v-if="loadingComments" class="pf-empty">
                <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
              </div>

              <div v-else-if="comments.length === 0 && !mobileCommentComposeOpen" class="pf-empty">
                <i class="ri-chat-3-line"></i>
                <strong>No Comments yet</strong>
                <span>Be the first to share your thoughts about this property!</span>
                <button
                  v-if="isAuthenticated"
                  type="button"
                  class="pf-cta-btn"
                  @click="mobileCommentComposeOpen = true"
                >
                  <i class="ri-chat-3-line"></i>
                  Add Comments
                </button>
              </div>

              <div v-else class="pf-comments-body">
                <div v-if="comments.length" class="pf-comments-list">
                  <article v-for="comment in comments" :key="comment.id" class="pf-comment">
                    <img
                      :src="comment.user.avatar || 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png'"
                      :alt="comment.user.name"
                      class="pf-comment__avatar"
                      @error="handleAvatarError"
                    />
                    <div>
                      <div class="pf-comment__meta">
                        <strong>{{ comment.user.name }}</strong>
                        <small>{{ formatCommentDate(comment.created_at) }}</small>
                      </div>
                      <p>{{ comment.comment }}</p>
                    </div>
                  </article>
                </div>

                <div class="pf-comments-compose" v-if="isAuthenticated && (mobileCommentComposeOpen || comments.length)">
                  <textarea
                    v-model="newComment.text"
                    placeholder="Add a comment..."
                    class="form-control"
                    rows="3"
                    :maxlength="1000"
                  ></textarea>
                  <button
                    type="button"
                    class="pf-cta-btn"
                    @click="submitComment"
                    :disabled="!newComment.text.trim() || submittingComment"
                  >
                    <i class="ri-chat-3-line"></i>
                    {{ submittingComment ? 'Submitting...' : 'Add Comments' }}
                  </button>
                </div>
                <div class="login-prompt" v-else-if="!isAuthenticated">
                  <div class="alert alert-info mb-0">
                    Please <a href="/login" class="alert-link">login</a> to add comments.
                  </div>
                </div>
              </div>
            </section>
            </div>

            <!-- Loading State -->
            <div v-else-if="loading" class="property-content ">
              <div class="text-center py-5">
                <div class="spinner-border" role="status" style="color: var(--color-primary);">
                  <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-3" style="color: var(--color-primary);">Loading property details...</p>
              </div>
            </div>

            <!-- Error State -->
            <div v-else-if="error" class="property-content ">
              <div class="text-center py-5">
                <i class="ri-error-warning-line text-danger mb-3" style="font-size: 48px;"></i>
                <h5>Failed to Load Property</h5>
                <p class="text-muted">{{ error }}</p>
                <button class="btn btn-primary" @click="fetchProperty">
                  <i class="ri-refresh-line me-2"></i>
                  Try Again
                </button>
              </div>
            </div>

            <div
              v-if="canViewPropertyViewings && !onlyShow && isMobileViewport && property"
              class="ps-mobile-approved-viewings"
            >
              <PropertyApprovedViewingsPanel
                mobile
                :viewings="approvedViewings"
                :loading="loadingApprovedViewings"
              />
            </div>

            <div
              v-if="canViewInternalUpdates && !onlyShow && isMobileViewport && property"
              class="ps-mobile-agent-updates"
            >
              <PropertyAgentUpdatesPanel
                mobile
                :updates="internalUpdates"
                :loading="loadingUpdates"
                :can-add="canAddInternalUpdate"
                :new-text="newUpdateText"
                :submitting="submittingUpdate"
                :can-delete="canDeleteUpdate"
                @update:new-text="newUpdateText = $event"
                @submit="submitInternalUpdate"
                @delete="deleteInternalUpdate"
              />
            </div>

          <!-- Desktop comments (left column, under the property content) -->
          <section class="ps-card ps-comments-card" v-if="!onlyShow && property && !isMobileViewport">
            <div class="ps-side-card__head">
              <span class="ps-side-card__icon"><i class="ri-chat-3-line"></i></span>
              <div>
                <p class="ps-side-card__title">Comments</p>
                <p class="ps-side-card__hint">Notes from your team on this listing</p>
              </div>
            </div>

            <div v-if="loadingComments" class="ps-side-card__empty">
              <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
            </div>
            <div v-else-if="comments.length === 0" class="ps-side-card__empty">
              <i class="ri-chat-3-line"></i>
              <span>No Comments yet</span>
            </div>
            <div v-else class="ps-comments-list">
              <div v-for="comment in comments" :key="comment.id" class="ps-comment-item">
                <div class="ps-comment-item__head">
                  <img
                    :src="comment.user.avatar || 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png'"
                    :alt="comment.user.name"
                    class="ps-comment-item__avatar"
                    @error="handleAvatarError"
                  />
                  <div>
                    <strong>{{ comment.user.name }}</strong>
                    <small>{{ formatCommentDate(comment.created_at) }}</small>
                  </div>
                </div>
                <p>{{ comment.comment }}</p>
              </div>
            </div>

            <div class="ps-comments-compose" v-if="isAuthenticated">
              <textarea
                v-model="newComment.text"
                placeholder="Add a comment..."
                class="form-control"
                rows="2"
                :maxlength="1000"
              ></textarea>
              <button
                type="button"
                class="ps-side-card__btn"
                @click="submitComment"
                :disabled="!newComment.text.trim() || submittingComment"
              >
                <i class="ri-add-line"></i>
                {{ submittingComment ? 'Submitting...' : 'Add Comments' }}
              </button>
            </div>
          </section>
        </div>

      <!-- Sidebar under small images -->
      <aside
        ref="propertySidebarColRef"
        class="ps-aside property-show-sidebar-col"
        v-show="!isMobileViewport"
      >
        <div ref="propertySidebarSpacerRef" class="property-sidebar-spacer" aria-hidden="true"></div>
        <div
          ref="propertySidebarStickyRef"
          class="sidebar-sticky-container"
          :class="{
            'sidebar-sticky-container--has-widgets': sidebarHasExtraWidgets,
            'sidebar-sticky-container--actions-open': showActionsDropdown,
          }"
        >
          <div
            ref="propertySidebarAgentRef"
            class="agent-sidebar-card ps-card"
            :class="{ 'agent-sidebar-card--actions-open': showActionsDropdown }"
          >
            <div class="agent-profile" v-if="property && property.agent">
              <img 
                :src="property.agent.avatar || 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png'" 
                alt="Agent" 
                class="agent-sidebar-avatar" 
              />
              <div class="agent-sidebar-info">
                <p class="agent-sidebar-name">{{ property.agent.name || 'Agent' }}</p>
                <button
                  v-if="!onlyShow"
                  type="button"
                  class="btn-show-agent-details" 
                  @click="goToAgentDetails(property.agent.id)"
                >
                  Show Agent Details
                </button>
              </div>
            </div>

            <div class="sidebar-section ps-access-row" v-if="isPropertyOwner || ((requestStatus?.owner_info_status === 'approved' && property?.canShowOwner) || (requestStatus?.unit_number_status === 'approved' && property?.canShowUnitNumber))">
              <div class="ps-access-pills">
                <div
                  v-if="isPropertyOwner || (requestStatus?.unit_number_status === 'approved' && property?.canShowUnitNumber)"
                  class="ps-access-pill"
                >
                  <i class="ri-home-4-line"></i>
                  <span>{{ isPropertyOwner ? (property.unit_number || 'Not Set') : getUnitNumber() }}</span>
                </div>
                <div
                  v-else-if="requestStatus?.unit_number_status === 'pending' && !onlyShow"
                  class="ps-access-pill ps-access-pill--pending"
                >
                  <i class="ri-time-line"></i>
                  <span>Pending</span>
                  <button type="button" class="btn-cancel-small" @click="cancelRequest('unit_number')">
                    <i class="ri-close-line"></i>
                  </button>
                </div>

                <button
                  v-if="isPropertyOwner || (requestStatus?.owner_info_status === 'approved' && property?.canShowOwner && getApprovedOwnerData())"
                  type="button"
                  class="ps-access-pill"
                  @click.stop="openOwnerDetailsModal"
                >
                  <i class="ri-user-line"></i>
                  <span>View Owner Info</span>
                </button>
              </div>
            </div>
           <!-- Property Actions Dropdown -->
            <div class="sidebar-section sidebar-section--property-actions" v-if="!onlyShow">
              <div class="property-actions-accordion" :class="{ 'is-open': showActionsDropdown }">
                <button
                  class="property-actions-accordion__header"
                  type="button"
                  :aria-expanded="showActionsDropdown"
                  @click="toggleActionsDropdown"
                >
                  <span class="property-actions-accordion__title">Property Action</span>
                  <i class="ri-arrow-down-s-fill property-actions-accordion__chevron" :class="{ 'is-up': showActionsDropdown }" aria-hidden="true"></i>
                </button>

                <div v-if="showActionsDropdown" ref="propertyActionsPanelRef" class="property-actions-accordion__body">
                  <PropertyActionsMenuContent
                        variant="dropdown"
                        :property="property"
                        :request-status="requestStatus"
                        :can-approve-listings="canApproveListings"
                        :can-generate-offer="canGenerateOffer"
                        :can-show-offers="canShowOffers"
                        :can-delete-property="canDeleteProperty"
                        :can-edit-property="canEditProperty"
                        :can-toggle-active="canToggleActive"
                        :can-assign-agent="canAssignAgent"
                        :can-use-property-chat="canUsePropertyChat"
                        :can-mark-as-converted="canMarkAsConverted"
                        :is-property-owner="isPropertyOwner"
                        :loading-request="loadingRequest"
                        :cancelling-request="cancellingRequest"
                        :cancelling-specific-request="cancellingSpecificRequest"
                        :format-date="formatDate"
                        :format-time="formatTime"
                        v-on="propertyMenuHandlers"
                         :can-view-history="canViewHistory"
                  />
                </div>
              </div>
            </div>
          </div>

          <div
            v-if="canViewPropertyViewings && !onlyShow && !isMobileViewport"
            class="sidebar-approved-viewings"
          >
            <PropertyApprovedViewingsPanel
              under-agent
              :viewings="approvedViewings"
              :loading="loadingApprovedViewings"
            />
          </div>

          <div
            v-if="canViewInternalUpdates && !onlyShow && !isMobileViewport"
            ref="propertySidebarUpdatesRef"
            class="sidebar-agent-updates-bottom"
          >
            <PropertyAgentUpdatesPanel
              under-agent
              :updates="internalUpdates"
              :loading="loadingUpdates"
              :can-add="canAddInternalUpdate"
              :new-text="newUpdateText"
              :submitting="submittingUpdate"
              :can-delete="canDeleteUpdate"
              @update:new-text="newUpdateText = $event"
              @submit="submitInternalUpdate"
              @delete="deleteInternalUpdate"
            />
          </div>

        </div>
      </aside>

      </div><!-- /.ps-layout -->
      </div><!-- /.ps-shell -->
    </div><!-- /.ps-page -->

    <!-- Assign Agent Modal -->
    <div v-if="showAssignAgentModal" class="modal-overlay" @click="showAssignAgentModal = false">
      <div class="modal-content" @click.stop>
        <div class="modal-header">
          <h4 class="text-white">
            <i class="ri-user-shared-line me-2"></i>
            Assign Property to Agent
          </h4>
          <button class="modal-close" @click="showAssignAgentModal = false">
            <i class="ri-close-line"></i>
          </button>
        </div>
        
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Select Agent</label>
       
          <v-select 
          v-model="selectedAgentId"
          :options="availableAgents"
          placeholder="Choose an agent..."
          label="name"
          :reduce="agent => agent.id"
          @update:modelValue="handleAgentChange"
        >
          <template #option="agent">
            {{ agent.name }} 
          </template>
        </v-select>

          </div>
          
          <div class="form-group">
            <label class="form-label">Assignment Notes (Optional)</label>
            <textarea 
              v-model="assignmentNotes" 
              class="form-control" 
              rows="3" 
              placeholder="Add any notes about this assignment..."
            ></textarea>
          </div>
        </div>
        
        <div class="modal-footer">
          <button class="btn-modal btn-modal-secondary" @click="showAssignAgentModal = false">
            Cancel
          </button>
          <button 
            class="btn-modal btn-modal-primary" 
            @click="assignToAgent"
            :disabled="!selectedAgentId || assigningAgent"
          >
            <i class="ri-user-shared-line me-2"></i>
            {{ assigningAgent ? 'Assigning...' : 'Assign Agent' }}
          </button>
        </div>
      </div>
    </div>

<!-- Owner Details Modal — teleported so fixed overlay escapes sidebar/router stacking contexts -->
<Teleport to="body">
<div v-if="showOwnerDetailsModal" class="modal-overlay owner-details-modal-overlay" @click="showOwnerDetailsModal = false">
  <div class="owner-card" role="dialog" aria-modal="true" aria-label="Owner Information" @click.stop>
    <button type="button" class="owner-card__close" aria-label="Close" @click="showOwnerDetailsModal = false">
      <i class="ri-close-line"></i>
    </button>

    <div class="owner-card__hero">
      <div class="owner-card__avatar" aria-hidden="true">{{ ownerCardInitials }}</div>
      <div class="owner-card__identity">
        <p class="owner-card__eyebrow">Owner</p>
        <h3 class="owner-card__name">{{ ownerCardFullName }}</h3>
        <div class="owner-card__chips" v-if="ownerCardChips.length">
          <span
            v-for="chip in ownerCardChips"
            :key="chip.label"
            class="owner-card__chip"
            :class="chip.tone"
          >{{ chip.label }}</span>
        </div>
      </div>
    </div>

    <div class="owner-card__body">
      <section class="owner-card__section" v-if="ownerHasContact">
        <h4 class="owner-card__section-title">
          <i class="ri-phone-line"></i>
          Contact
        </h4>
        <div class="owner-card__rows">
          <div class="owner-card__row" v-if="getOwnerDataForModal()?.phone_number">
            <div class="owner-card__row-text">
              <span class="owner-card__label">Primary phone</span>
              <strong class="owner-card__value">{{ getOwnerDataForModal()?.phone_number }}</strong>
            </div>
            <div class="owner-card__actions">
              <button type="button" class="owner-card__action owner-card__action--call" title="Call" @click="callOwner(getOwnerDataForModal()?.phone_number)">
                <i class="ri-phone-fill"></i>
              </button>
              <button type="button" class="owner-card__action owner-card__action--wa" title="WhatsApp" @click="whatsappOwner(getOwnerDataForModal()?.phone_number)">
                <i class="ri-whatsapp-line"></i>
              </button>
            </div>
          </div>

          <div class="owner-card__row" v-if="getOwnerDataForModal()?.whatsapp_number">
            <div class="owner-card__row-text">
              <span class="owner-card__label">WhatsApp</span>
              <strong class="owner-card__value">{{ getOwnerDataForModal()?.whatsapp_number }}</strong>
            </div>
            <div class="owner-card__actions">
              <button type="button" class="owner-card__action owner-card__action--wa" title="Open WhatsApp" @click="whatsappOwner(getOwnerDataForModal()?.whatsapp_number)">
                <i class="ri-whatsapp-line"></i>
              </button>
            </div>
          </div>

          <div class="owner-card__row" v-if="getOwnerDataForModal()?.second_phone_number">
            <div class="owner-card__row-text">
              <span class="owner-card__label">Secondary phone</span>
              <strong class="owner-card__value">{{ getOwnerDataForModal()?.second_phone_number }}</strong>
            </div>
            <div class="owner-card__actions">
              <button type="button" class="owner-card__action owner-card__action--call" title="Call" @click="callOwner(getOwnerDataForModal()?.second_phone_number)">
                <i class="ri-phone-fill"></i>
              </button>
            </div>
          </div>

          <div class="owner-card__row" v-if="getOwnerDataForModal()?.email">
            <div class="owner-card__row-text">
              <span class="owner-card__label">Email</span>
              <strong class="owner-card__value">{{ getOwnerDataForModal()?.email }}</strong>
            </div>
            <div class="owner-card__actions">
              <button type="button" class="owner-card__action owner-card__action--mail" title="Send Email" @click="emailOwner(getOwnerDataForModal()?.email)">
                <i class="ri-mail-fill"></i>
              </button>
            </div>
          </div>
        </div>
      </section>

      <section class="owner-card__section" v-if="hasPersonalInfo">
        <h4 class="owner-card__section-title">
          <i class="ri-map-pin-line"></i>
          Location
        </h4>
        <div class="owner-card__meta owner-card__meta--single">
          <div class="owner-card__meta-item">
            <span>{{ getLocationLabel() }}</span>
            <strong>{{ getOwnerDataForModal()?.location_name || getOwnerDataForModal()?.location_id }}</strong>
          </div>
        </div>
      </section>

      <section class="owner-card__section" v-if="hasOwnerDocuments">
        <h4 class="owner-card__section-title">
          <i class="ri-folder-2-line"></i>
          Documents
        </h4>
        <div class="owner-card__docs">
          <button
            type="button"
            class="owner-card__doc"
            v-if="getOwnerDataForModal()?.id_front_path || getOwnerDataForModal()?.id_front_url"
            @click="viewDocument(getOwnerDataForModal()?.id_front_path || getOwnerDataForModal()?.id_front_url)"
          >
            <i class="ri-id-card-line"></i>
            <span>ID Front</span>
          </button>
          <button
            type="button"
            class="owner-card__doc"
            v-if="getOwnerDataForModal()?.id_back_path || getOwnerDataForModal()?.id_back_url"
            @click="viewDocument(getOwnerDataForModal()?.id_back_path || getOwnerDataForModal()?.id_back_url)"
          >
            <i class="ri-id-card-line"></i>
            <span>ID Back</span>
          </button>
          <button
            type="button"
            class="owner-card__doc"
            v-if="getOwnerDataForModal()?.passport_copy_path || getOwnerDataForModal()?.passport_copy_url"
            @click="viewDocument(getOwnerDataForModal()?.passport_copy_path || getOwnerDataForModal()?.passport_copy_url)"
          >
            <i class="ri-passport-line"></i>
            <span>Passport</span>
          </button>
          <button
            type="button"
            class="owner-card__doc"
            v-if="getOwnerDataForModal()?.visa_copy_path || getOwnerDataForModal()?.visa_copy_url"
            @click="viewDocument(getOwnerDataForModal()?.visa_copy_path || getOwnerDataForModal()?.visa_copy_url)"
          >
            <i class="ri-file-text-line"></i>
            <span>Visa</span>
          </button>
        </div>
      </section>
    </div>

    <div class="owner-card__footer">
      <button type="button" class="owner-card__done" @click="showOwnerDetailsModal = false">
        Close
      </button>
    </div>
  </div>
</div>
</Teleport>

<!-- Mark as Sold Out Modal -->
<div v-if="showSoldOutModal" class="modal-overlay" @click="closeSoldOutModal">
  <div class="modal-content sold-out-modal-content" @click.stop>
    <div class="modal-header sold-out-modal-header">
      <div class="sold-out-header-inner">
        <h4 class="sold-out-modal-title">
          <i class="ri-award-line me-2"></i>
          Mark as Sold Out
        </h4>
        <p class="sold-out-modal-subtitle">
          {{ showSoldSellerStep ? 'Seller details & documents' :
             (!soldByChoice ? 'Choose how this property was sold' :
             (soldByChoice === 'oia' ? 'Choose the selling agent' : 'Add the new owner details')) }}
        </p>
      </div>
      <button type="button" class="modal-close" @click="closeSoldOutModal" aria-label="Close">
        <i class="ri-close-line"></i>
      </button>
    </div>

    <div class="modal-body sold-out-modal-body">
      <!-- Last step of "Sold by OIA → OIA Agent": seller of this sale — saved on the listing
           and given to the deal created for it (seller party + documents). Required. -->
      <template v-if="showSoldSellerStep">
        <ListingPartyStep
          label="Seller"
          v-model:details="soldSeller"
          :files="soldSellerFiles"
          :doc-types="soldSellerDocTypes"
          :required-doc-types="soldSellerRequiredDocTypes"
          :nationalities="ownerNationalities"
          :errors="soldSellerErrors"
          :show-errors="soldSellerShowErrors"
          :submitting="soldSellerSubmitting"
          :confirm-label="pendingSoldAgentIsMe ? 'Continue' : 'Confirm Sale'"
          @files="setSoldSellerFiles"
          @back="backFromSoldSeller"
          @confirm="continueSoldSeller"
        />
      </template>

      <!-- المستوى الأول: الخيارات الرئيسية -->
      <template v-else-if="!soldByChoice">
        <div class="sold-out-options">
          <div class="option-card" @click="selectSoldBy('oia')">
            <div class="option-icon"><i class="ri-building-line"></i></div>
            <div class="option-content">
              <h6>Sold by {{ brandCompanyShort }}</h6>
              <p>Sold by {{ brandCompanyFull }}</p>
            </div>
            <div class="option-arrow"><i class="ri-arrow-right-s-line"></i></div>
          </div>
          
          <div class="option-card" @click="selectSoldBy('owner')">
            <div class="option-icon"><i class="ri-home-2-line"></i></div>
            <div class="option-content">
              <h6>Sold by Owner</h6>
              <p>Direct owner sale</p>
            </div>
            <div class="option-arrow"><i class="ri-arrow-right-s-line"></i></div>
          </div>
        </div>
      </template>

      <!-- المستوى الثاني: اختيار نوع البيع داخل OIA -->
      <template v-else-if="soldByChoice === 'oia' && !showOIAgentSelection">
        <div class="sold-out-options">
          <div class="option-card" @click="openOIAgentSelection">
            <div class="option-icon"><i class="ri-user-star-line"></i></div>
            <div class="option-content">
              <h6>{{ brandCompanyShort }} Agent</h6>
              <p>Sold by a {{ brandCompanyShort }} agent (you or another)</p>
            </div>
            <div class="option-arrow"><i class="ri-arrow-right-s-line"></i></div>
          </div>
          
          <div class="option-card" @click="openAToAModalForSale">
            <div class="option-icon"><i class="ri-user-shared-line"></i></div>
            <div class="option-content">
              <h6>A to A Transaction</h6>
              <p>Sold to another agent/company</p>
            </div>
            <div class="option-arrow"><i class="ri-arrow-right-s-line"></i></div>
          </div>
        </div>
        <!-- زر Back للرجوع للمستوى الأول -->
        <div class="text-center mt-3">
          <button type="button" class="btn-modal btn-modal-secondary" @click="soldByChoice = null">
            Back
          </button>
        </div>
      </template>

      <!-- اختيار الـ OIA Agent -->
      <template v-else-if="showOIAgentSelection">
        <div class="sold-out-add-owner-step">
          <p class="sold-out-step-text">Select the {{ brandCompanyShort }} agent who sold this property</p>
          
          <div class="form-group mb-3">
            <label class="form-label">Select Agent *</label>
            <v-select 
                v-model="selectedSoldByAgent"
                :options="availableAgentsForSoldBy"
                placeholder="Choose an agent..."
                label="name"
                :reduce="agent => agent.id"
                :loading="loadingAgentsForSoldBy"
            >
                <template #option="agent">
                    {{ agent.name }}
                </template>
            </v-select>
            <div v-if="availableAgentsForSoldBy.length === 0 && !loadingAgentsForSoldBy" class="text-danger mt-1">
                No agents available. Please contact administrator.
            </div>
          </div>
          
          <div class="d-flex gap-2">
            <button type="button" class="btn-modal btn-modal-secondary" @click="backToOIAOptions">
              Back
            </button>
            <button 
                type="button" 
                class="btn-modal btn-modal-primary" 
                @click="markAsSoldByOIAgent"
                :disabled="!selectedSoldByAgent"
            >
              Confirm
            </button>
          </div>
        </div>
      </template>

      <!-- إضافة مالك جديد (حالة me) -->
      <template v-else-if="soldByChoice === 'me'">
        <div class="sold-out-add-owner-step">
          <p class="sold-out-step-text">Add the new owner details before marking as sold.</p>
          <div class="d-flex gap-2">
            <button type="button" class="btn-modal btn-modal-secondary" @click="backToOIAOptions">
              Back
            </button>
            <button type="button" class="btn-modal btn-modal-primary" @click="openAddOwnerModal('owner')">
              Add New Owner
            </button>
          </div>
        </div>
      </template>
    </div>

    <!-- مفيش Footer مع Cancel -->
  </div>
</div>
<!-- Mark as Rented Modal -->
<div v-if="showRentedModal" class="modal-overlay" @click="closeRentedModal">
  <div class="modal-content sold-out-modal-content" @click.stop>
    <div class="modal-header sold-out-modal-header">
      <div class="sold-out-header-inner">
        <h4 class="sold-out-modal-title">
          <i class="ri-home-gear-line me-2"></i>
          Mark as Rented
        </h4>
        <p class="sold-out-modal-subtitle">
          {{ showLandlordStep ? 'Landlord details & documents' :
             (!rentedByChoice ? 'Choose how this property was rented' :
             (rentedByChoice === 'oia' ? 'Choose the renting agent' : 'Add the new tenant details')) }}
        </p>
      </div>
      <button type="button" class="modal-close" @click="closeRentedModal">
        <i class="ri-close-line"></i>
      </button>
    </div>

    <div class="modal-body sold-out-modal-body">
      <!-- Last step of "Rented by OIA → OIA Agent": landlord + documents (required) — saved
           on the listing and given to the rental deal created for this unit. -->
      <template v-if="showLandlordStep">
        <ListingPartyStep
          label="Landlord"
          v-model:details="soldSeller"
          :files="soldSellerFiles"
          :doc-types="soldSellerDocTypes"
          :required-doc-types="soldSellerRequiredDocTypes"
          :nationalities="ownerNationalities"
          :errors="soldSellerErrors"
          :show-errors="soldSellerShowErrors"
          :submitting="soldSellerSubmitting"
          :confirm-label="pendingSoldAgentIsMe ? 'Continue' : 'Confirm Rental'"
          @files="setSoldSellerFiles"
          @back="backFromLandlord"
          @confirm="continueLandlord"
        />
      </template>

      <!-- المستوى الأول -->
      <template v-else-if="!rentedByChoice">
        <div class="sold-out-options">
          <div class="option-card" @click="selectRentedBy('oia')">
            <div class="option-icon"><i class="ri-building-line"></i></div>
            <div class="option-content">
              <h6>Rented by {{ brandCompanyShort }}</h6>
              <p>Rented by {{ brandCompanyFull }}</p>
            </div>
            <div class="option-arrow"><i class="ri-arrow-right-s-line"></i></div>
          </div>
          
          <div class="option-card" @click="selectRentedBy('owner')">
            <div class="option-icon"><i class="ri-home-2-line"></i></div>
            <div class="option-content">
              <h6>Rented by Owner</h6>
              <p>Direct owner rental</p>
            </div>
            <div class="option-arrow"><i class="ri-arrow-right-s-line"></i></div>
          </div>
        </div>
      </template>

      <!-- المستوى الثاني: OIA Options -->
      <template v-else-if="rentedByChoice === 'oia' && !showOIAgentSelectionRent">
        <div class="sold-out-options">
          <div class="option-card" @click="openOIAgentSelectionRent">
            <div class="option-icon"><i class="ri-user-star-line"></i></div>
            <div class="option-content">
              <h6>{{ brandCompanyShort }} Agent</h6>
              <p>Rented by a {{ brandCompanyShort }} agent (you or another)</p>
            </div>
            <div class="option-arrow"><i class="ri-arrow-right-s-line"></i></div>
          </div>
          
          <div class="option-card" @click="openAToAModalForRent">
            <div class="option-icon"><i class="ri-user-shared-line"></i></div>
            <div class="option-content">
              <h6>A to A Transaction</h6>
              <p>Rented to another agent/company</p>
            </div>
            <div class="option-arrow"><i class="ri-arrow-right-s-line"></i></div>
          </div>
        </div>
            <div class="text-center mt-3">
                <button type="button" class="btn-modal btn-modal-secondary" @click="rentedByChoice = null">
                    Back
                </button>
            </div>
      </template>

      <!-- اختيار الـ OIA Agent للإيجار -->
      <template v-else-if="showOIAgentSelectionRent">
        <div class="sold-out-add-owner-step">
          <p class="sold-out-step-text">Select the {{ brandCompanyShort }} agent who rented this property</p>
          
          <div class="form-group mb-3">
            <label class="form-label">Rented Date *</label>
            <input type="date" v-model="rentedDate" class="form-control" :min="today" required />
          </div>
          
          <div class="form-group mb-3">
            <label class="form-label">Select Agent *</label>
            <v-select 
                v-model="selectedRentedByAgent"
                :options="availableAgentsForRentedBy"
                placeholder="Choose an agent..."
                label="name"
                :reduce="agent => agent.id"
                :loading="loadingAgentsForRentedBy"
            />
          </div>
          
          <div class="d-flex gap-2">
            <button type="button" class="btn-modal btn-modal-secondary" @click="backToOIAOptionsRent">
              Back
            </button>
            <button 
                type="button" 
                class="btn-modal btn-modal-primary" 
                @click="markAsRentedByOIAgent"
                :disabled="!selectedRentedByAgent || !rentedDate"
            >
              Confirm
            </button>
          </div>
        </div>
      </template>

      <!-- حالة me (نفس المستخدم) -->
      <template v-else-if="rentedByChoice === 'me'">
        <div class="sold-out-add-owner-step">
          <p class="sold-out-step-text">Add the new tenant details before marking as rented.</p>
          <div class="form-group mb-3">
            <label class="form-label">Rented Date *</label>
            <input type="date" v-model="rentedDate" class="form-control" :min="today" required />
          </div>
          <div class="d-flex gap-2">
            <button type="button" class="btn-modal btn-modal-secondary" @click="backToOIAOptionsRent">
              Back
            </button>
            <button type="button" class="btn-modal btn-modal-primary" @click="openAddOwnerModal('tenant')">
              Add New Tenant
            </button>
          </div>
        </div>
      </template>

      <!-- حالة owner -->
      <template v-else-if="rentedByChoice === 'owner'">
        <div class="sold-out-add-owner-step">
          <p class="sold-out-step-text">Confirm rental by owner</p>
          <div class="form-group mb-3">
            <label class="form-label">Rented Date *</label>
            <input type="date" v-model="rentedDate" class="form-control" :min="today" required />
          </div>
          <div class="d-flex gap-2">
            <button type="button" class="btn-modal btn-modal-secondary" @click="rentedByChoice = null">
              Back
            </button>
            <button type="button" class="btn-modal btn-modal-primary" @click="markAsRentedByOwnerConfirm">
              Confirm
            </button>
          </div>
        </div>
      </template>
    </div>

    <!-- مفيش Cancel هنا -->
  </div>
</div>
<!-- A to A Modal -->
<div v-if="showAToAModal" class="modal-overlay" @click="closeAToAModal">
  <div class="modal-content" style="max-width: 500px;" @click.stop>
    <div class="modal-header">
      <div class="header-content">
        <i class="ri-user-shared-line header-icon"></i>
        <div>
          <h4 class="modal-title">A to A Transaction</h4>
          <p class="modal-subtitle">Enter the receiving agent/company details</p>
        </div>
      </div>
      <button class="modal-close" @click="closeAToAModal">
        <i class="ri-close-line"></i>
      </button>
    </div>
    
    <div class="modal-body">
      <div class="form-group mb-3">
        <label class="form-label">Company Name <span class="text-danger">*</span></label>
        <input type="text" v-model="aToAData.company_name" class="form-control" placeholder="Enter company name" />
      </div>
      <div class="form-group mb-3">
        <label class="form-label">Agent Name <span class="text-danger">*</span></label>
        <input type="text" v-model="aToAData.agent_name" class="form-control" placeholder="Enter agent name" />
      </div>
      
      <div class="form-group mb-3">
        <label class="form-label">Agent Phone <span class="text-danger">*</span></label>
        <input type="tel" v-model="aToAData.agent_phone" class="form-control" placeholder="Enter agent phone number" />
      </div>
      
      <div class="form-group mb-3">
        <label class="form-label">Commercial License Number <span class="text-danger">*</span></label>
        <input type="text" v-model="aToAData.commercial_license" class="form-control" placeholder="Enter commercial license number" />
      </div>
      
      <div class="form-group" v-if="aToAType === 'rented'">
        <label class="form-label">Rented Date <span class="text-danger">*</span></label>
        <input type="date" v-model="rentedDate" class="form-control" :min="today" required />
      </div>
    </div>
    
    <div class="modal-footer">
      <button 
        class="btn-modal btn-modal-primary w-100" 
        @click="aToAType === 'sold' ? submitAToA() : submitAToAForRent()"
        :disabled="submittingATO || !aToAData.company_name.trim() || !aToAData.agent_name.trim() || !aToAData.agent_phone.trim() || !aToAData.commercial_license.trim() || (aToAType === 'rented' && !rentedDate)"
      >
        <i class="ri-checkbox-circle-line me-2"></i>
        {{ submittingATO ? 'Submitting...' : 'Confirm Transaction' }}
      </button>
    </div>
  </div>
</div>
<!-- Other Company Modal -->
<div v-if="showOtherCompanyModal" class="modal-overlay" @click="closeOtherCompanyModal">
  <div class="modal-content" style="max-width: 500px;" @click.stop>
    <div class="modal-header">
      <div class="header-content">
        <i class="ri-building-line header-icon"></i>
        <div>
          <h4 class="modal-title">Other Company Details</h4>
          <p class="modal-subtitle">Enter the company and agent information</p>
        </div>
      </div>
      <button class="modal-close" @click="closeOtherCompanyModal">
        <i class="ri-close-line"></i>
      </button>
    </div>
    
    <div class="modal-body">
      <!-- Company Name -->
      <div class="form-group mb-3">
        <label class="form-label">Company Name <span class="text-danger">*</span></label>
        <input 
          type="text" 
          v-model="otherCompanyData.company_name" 
          class="form-control" 
          placeholder="Enter company name"
          :class="{ 'is-invalid': !otherCompanyData.company_name.trim() && submittedOtherCompany }"
        />
        <div class="invalid-feedback" v-if="!otherCompanyData.company_name.trim() && submittedOtherCompany">
          Company name is required
        </div>
      </div>
      
      <!-- Agent Name -->
      <div class="form-group mb-3">
        <label class="form-label">Agent Name <span class="text-danger">*</span></label>
        <input 
          type="text" 
          v-model="otherCompanyData.agent_name" 
          class="form-control" 
          placeholder="Enter agent name"
          :class="{ 'is-invalid': !otherCompanyData.agent_name.trim() && submittedOtherCompany }"
        />
        <div class="invalid-feedback" v-if="!otherCompanyData.agent_name.trim() && submittedOtherCompany">
          Agent name is required
        </div>
      </div>
      
      <!-- Agent Phone -->
      <div class="form-group mb-3">
        <label class="form-label">Agent Phone <span class="text-danger">*</span></label>
        <input 
          type="tel" 
          v-model="otherCompanyData.agent_phone" 
          class="form-control" 
          placeholder="Enter agent phone number"
          :class="{ 'is-invalid': !otherCompanyData.agent_phone.trim() && submittedOtherCompany }"
        />
        <div class="invalid-feedback" v-if="!otherCompanyData.agent_phone.trim() && submittedOtherCompany">
          Agent phone is required
        </div>
      </div>
      
      <!-- Agent Email -->
      <div class="form-group mb-3">
        <label class="form-label">Agent Email</label>
        <input 
          type="email" 
          v-model="otherCompanyData.agent_email" 
          class="form-control" 
          placeholder="Enter agent email (optional)"
        />
      </div>
      
      <!-- Rented Date (only for rent type) -->
      <div class="form-group" v-if="otherCompanyType === 'rented'">
        <label class="form-label">Rented Date <span class="text-danger">*</span></label>
        <input 
          type="date" 
          v-model="rentedDate" 
          class="form-control"
          :min="today"
          required
          :class="{ 'is-invalid': !rentedDate && submittedOtherCompany }"
        />
        <div class="invalid-feedback" v-if="!rentedDate && submittedOtherCompany">
          Rented date is required
        </div>
      </div>
    </div>
    
    <div class="modal-footer">
      <button class="btn-modal btn-modal-secondary" @click="closeOtherCompanyModal">
        Cancel
      </button>
      <button 
        class="btn-modal btn-modal-primary" 
        @click="submitOtherCompany"
        :disabled="submittingOtherCompany || !otherCompanyData.company_name.trim() || !otherCompanyData.agent_name.trim() || !otherCompanyData.agent_phone.trim()"
      >
        <i class="ri-checkbox-circle-line me-2"></i>
        {{ submittingOtherCompany ? 'Submitting...' : (otherCompanyType === 'sold' ? 'Mark as Sold' : 'Mark as Rented') }}
      </button>
    </div>
  </div>
</div>
<!-- Add New Owner Modal (for Sold by Me / Oia) -->
<div v-if="showAddOwnerModal" class="modal-overlay add-owner-modal-overlay" @click="showAddOwnerModal = false">
  <div class="modal-content add-owner-modal-content" style="max-width: 1200px; width: 95%; max-height: 95vh; overflow-y: auto;" @click.stop>
    <div class="modal-header sold-out-modal-header">
      <div class="sold-out-header-inner">
        <h4 class="sold-out-modal-title">
          <i class="ri-user-add-line me-2"></i>
          Add New {{ addPersonType === 'tenant' ? 'Tenant' : 'Owner' }}
        </h4>
        <p class="sold-out-modal-subtitle">Enter the new owner details for this property</p>
      </div>
      <button type="button" class="modal-close" @click="showAddOwnerModal = false" aria-label="Close">
        <i class="ri-close-line"></i>
      </button>
    </div>
    <div class="modal-body add-owner-modal-body" style="padding: 1.5rem;">
      <div class="row g-3">
        <!-- Salutation -->
        <div class="col-md-4">
          <label class="form-label">Salutation <span class="text-danger">*</span></label>
          <select v-model="newOwner.salutation" class="form-select">
            <option value="">Select...</option>
            <option>Mr</option>
            <option>Mrs</option>
            <option>Ms</option>
            <option>Dr</option>
          </select>
        </div>
        <!-- First Name -->
        <div class="col-md-4">
          <label class="form-label">First Name <span class="text-danger">*</span></label>
          <input v-model="newOwner.first_name" type="text" class="form-control" placeholder="First name" @input="onlyLettersOwner('first_name')" />
        </div>
        <!-- Last Name -->
        <div class="col-md-4">
          <label class="form-label">Last Name <span class="text-danger">*</span></label>
          <input v-model="newOwner.last_name" type="text" class="form-control" placeholder="Last name" @input="onlyLettersOwner('last_name')" />
        </div>
        <!-- Email -->
        <div class="col-md-6">
          <label class="form-label">Email</label>
          <input v-model="newOwner.email" type="email" class="form-control" placeholder="Email" />
        </div>
        <!-- Phone -->
        <div class="col-md-6">
          <label class="form-label">Phone <span class="text-danger">*</span></label>
          <input v-model="newOwner.phone_number" type="text" class="form-control" placeholder="Phone number" @input="onlyNumbersOwner('phone_number')" />
        </div>
        <!-- Whatsapp Number -->
        <div class="col-md-6">
          <label class="form-label">Whatsapp Number</label>
          <input v-model="newOwner.whatsapp_number" type="text" class="form-control" placeholder="Whatsapp number" @input="onlyNumbersOwner('whatsapp_number')" />
        </div>
        <!-- Second Phone -->
        <div class="col-md-6">
          <label class="form-label">Second Phone</label>
          <input v-model="newOwner.second_phone_number" type="text" class="form-control" placeholder="Second phone" @input="onlyNumbersOwner('second_phone_number')" />
        </div>
        <!-- Nationality -->
        <div class="col-md-6">
          <label class="form-label">Nationality</label>
          <v-select v-model="newOwner.nationality" :options="ownerNationalities" placeholder="Select nationality" @update:modelValue="handleOwnerNationalityChange" />
        </div>
        <!-- Residency Status -->
        <div class="col-md-3">
          <label class="form-label">Residency Status</label>
          <select v-model="newOwner.residency_status" class="form-select" :disabled="newOwner.nationality === 'UAE'">
            <option value="">Select...</option>
            <option value="resident">Resident</option>
            <option value="non_resident">Non Resident</option>
          </select>
        </div>
        <!-- Location -->
        <div class="col-md-3">
          <label class="form-label">{{ getOwnerLocationLabel() }}</label>
          <v-select v-model="newOwner.location_id" :options="ownerLocations" label="name" :reduce="(loc) => loc.id" :placeholder="getOwnerLocationPlaceholder()" :disabled="!newOwner.residency_status || ownerLocations.length === 0" />
        </div>
        <!-- Documents Section -->
        <div class="col-12">
          <hr class="my-3">
          <h6 class="mb-3">Documents</h6>
        </div>
        <!-- ID Front -->
        <div class="col-md-6 col-lg-3">
          <label class="form-label">ID Front</label>
          <input type="file" class="form-control" @change="handleOwnerFileUpload($event, 'id_front')" accept="image/*,.pdf">
          <div v-if="newOwner.id_front" class="mt-1">
            <small class="text-success">File selected: {{ newOwner.id_front.name }}</small>
          </div>
        </div>
        <!-- ID Back -->
        <div class="col-md-6 col-lg-3">
          <label class="form-label">ID Back</label>
          <input type="file" class="form-control" @change="handleOwnerFileUpload($event, 'id_back')" accept="image/*,.pdf">
          <div v-if="newOwner.id_back" class="mt-1">
            <small class="text-success">File selected: {{ newOwner.id_back.name }}</small>
          </div>
        </div>
        <!-- Visa Copy -->
        <div class="col-md-6 col-lg-3">
          <label class="form-label">Visa Copy</label>
          <input type="file" class="form-control" @change="handleOwnerFileUpload($event, 'visa_copy')" accept="image/*,.pdf">
          <div v-if="newOwner.visa_copy" class="mt-1">
            <small class="text-success">File selected: {{ newOwner.visa_copy.name }}</small>
          </div>
        </div>
        <!-- Passport Copy -->
        <div class="col-md-6 col-lg-3">
          <label class="form-label">Passport Copy</label>
          <input type="file" class="form-control" @change="handleOwnerFileUpload($event, 'passport_copy')" accept="image/*,.pdf">
          <div v-if="newOwner.passport_copy" class="mt-1">
            <small class="text-success">File selected: {{ newOwner.passport_copy.name }}</small>
          </div>
        </div>
        <!-- Additional Documents -->
        <div class="col-12">
          <label class="form-label">Additional Documents</label>
          <input type="file" class="form-control" multiple accept=".pdf,.jpg,.jpeg,.png,.svg" @change="handleOwnerAdditionalDocumentsUpload">
          <div v-if="newOwner.additionalDocuments && newOwner.additionalDocuments.length" class="mt-2">
            <small class="text-muted d-block mb-1">Selected ({{ newOwner.additionalDocuments.length }})</small>
            <div v-for="(item, idx) in newOwner.additionalDocuments" :key="'new-' + idx" class="d-flex align-items-center justify-content-between small mb-1">
              <span class="text-truncate">{{ item.name || item.file?.name }}</span>
              <button type="button" class="btn btn-sm btn-outline-danger ms-2" @click="removeOwnerAdditionalDocument(idx)">Remove</button>
            </div>
          </div>
          <small class="text-muted">PDF, JPG, PNG, SVG. Max 10MB per file.</small>
        </div>
        <!-- Notes -->
        <div class="col-12">
          <label class="form-label">Notes</label>
          <textarea v-model="newOwner.notes" rows="3" class="form-control" placeholder="Additional notes..."></textarea>
        </div>
      </div>
    </div>
    <div class="modal-footer sold-out-modal-footer">
      <button type="button" class="btn-modal btn-modal-secondary" @click="showAddOwnerModal = false">Cancel</button>
      <button
        type="button"
        class="btn-modal btn-modal-primary"
        :disabled="isSubmittingOwner || !newOwner.first_name?.trim() || !newOwner.last_name?.trim() || !newOwner.phone_number?.trim() || !newOwner.salutation"
        @click="submitNewOwnerAndMarkSold"
      >
        <span v-if="isSubmittingOwner" class="spinner-border spinner-border-sm me-2"></span>
        {{ isSubmittingOwner ? 'Saving...' : 'Save Owner' }}
      </button>
    </div>
  </div>
</div>
    <!-- Lightbox Modal -->
    <div v-if="showLightbox && property && property.gallery_images" class="lightbox-overlay" @click="closeLightbox">
      <div class="lightbox-content" @click.stop>
        <div class="lightbox-header">
          <div class="lightbox-header-right">
          <button class="lightbox-close" @click="closeLightbox">
            <i class="ri-close-line"></i>
          </button>
          </div>
        
        </div>

        
        <div class="lightbox-main">
          <button class="lightbox-nav lightbox-prev" @click="prevImage" :disabled="currentImageIndex === 0">
            <i class="ri-arrow-left-s-line"></i>
          </button>
          
          <div class="lightbox-image-container">
            <img 
              :src="getImageUrl(property.gallery_images[currentImageIndex]?.image_url_final)" 
              :alt="'Property image ' + (currentImageIndex + 1)" 
              class="lightbox-image" 
            />
          </div>
          
          <button class="lightbox-nav lightbox-next" @click="nextImage" :disabled="currentImageIndex === (property.gallery_images.length - 1)">
            <i class="ri-arrow-right-s-line"></i>
          </button>
        </div>

        <div class="lightbox-thumbnails">
          <div 
            v-for="(image, index) in property.gallery_images" 
            :key="index" 
            class="lightbox-thumbnail"
            :class="{ active: currentImageIndex === index }"
            @click="setCurrentImage(index)"
          >
            <img :src="getImageUrl(image.image_url_final)" :alt="'Thumbnail ' + (index + 1)" />
          </div>
        </div>
      </div>
    </div>
    </div>

  <!-- Floor Plan Slider Modal -->
<div v-if="showFloorPlanSlider && property && property.floor_plans" class="lightbox-overlay" @click="closeFloorPlanSlider">
  <div class="lightbox-content floor-plan-slider" @click.stop>
    <div class="lightbox-header">
      <!-- <div class="floor-plan-title">
        <i class="ri-building-line me-2"></i>
        Floor Plans
      </div> -->
      <div class="lightbox-header-right">
        <div class="lightbox-counter">
          {{ currentFloorPlanIndex + 1 }} / {{ property.floor_plans.length }}
        </div>
        <button class="lightbox-close" @click="closeFloorPlanSlider">
          <i class="ri-close-line"></i>
        </button>
      </div>
    </div>
    
    <div class="lightbox-main floor-plan-main">
      <button class="lightbox-nav lightbox-prev" @click="prevFloorPlan" :disabled="currentFloorPlanIndex === 0">
        <i class="ri-arrow-left-s-line"></i>
      </button>
      
      <div class="floor-plan-image-container">
        <img 
          :src="property.floor_plans[currentFloorPlanIndex]?.image_url" 
          :alt="property.floor_plans[currentFloorPlanIndex]?.name || 'Floor Plan'"
          class="floor-plan-slider-image"
          @error="handleFloorPlanError"
        />
        <div class="floor-plan-name-display" v-if="property.floor_plans[currentFloorPlanIndex]?.name" >
          {{ property.floor_plans[currentFloorPlanIndex].name }}
        </div>
      </div>
      
      <button class="lightbox-nav lightbox-next" @click="nextFloorPlan" :disabled="currentFloorPlanIndex === (property.floor_plans.length - 1)">
        <i class="ri-arrow-right-s-line"></i>
      </button>
    </div>

    <div class="lightbox-thumbnails floor-plan-thumbnails">
      <div 
        v-for="(floorPlan, index) in property.floor_plans" 
        :key="floorPlan.id" 
        class="lightbox-thumbnail floor-plan-thumbnail"
        :class="{ active: currentFloorPlanIndex === index }"
        @click="setCurrentFloorPlan(index)"
      >
        <img :src="floorPlan.image_url" :alt="floorPlan.name || 'Thumbnail'" @error="handleFloorPlanError" />
        <div class="floor-plan-thumbnail-name" v-if="floorPlan.name">
          {{ floorPlan.name }}
        </div>
      </div>
    </div>
    
    <div class="floor-plan-actions-bottom">
    
      
    </div>
  </div>
</div>
<!-- Viewing Request Modal -->
<div v-if="showViewingModal" class="modal-overlay" @click="showViewingModal = false">
  <div class="modal-content vc-modal vc-modal--schedule" @click.stop>
    <div class="modal-header">
      <h6>
        <span class="vc-badge" aria-hidden="true"><i class="ri-calendar-event-line"></i></span>
        Schedule a viewing
      </h6>
      <button class="modal-close" @click="showViewingModal = false">
        <i class="ri-close-line"></i>
      </button>
    </div>
    
    <div class="modal-body">
      <ViewingSlotPicker
        v-model:date="viewingRequest.date"
        v-model:time="viewingRequest.time"
        :min="today"
        :slots="timeSlots"
        note="the agent will confirm"
      />
      
     
      
  
    </div>
    
    <div class="modal-footer">
      <button class="btn-modal btn-modal-secondary" @click="showViewingModal = false">
        Cancel
      </button>
      <button 
        class="btn-modal btn-modal-primary" 
        @click="submitViewingRequest"
        :disabled="!viewingRequest.date || !viewingRequest.time || submittingViewing"
      >
        <i class="ri-send-plane-line me-2"></i>
        {{ submittingViewing ? 'Submitting...' : 'Submit Request' }}
      </button>
    </div>
  </div>
</div>


<!-- Cancel Reason Modal -->
<div v-if="showCancelViewingModal" class="modal-overlay">
  <div class="modal-content vc-modal" @click.stop>
    <div class="modal-header">
      <h6>
        <span class="vc-badge" aria-hidden="true"><i class="ri-calendar-close-line"></i></span>
        Cancel viewing request?
      </h6>
      <button class="modal-close"  @click="closeCancelReasonModal" :disabled="cancellingSpecificRequest">
        <i class="ri-close-line"></i>
      </button>
    </div>
      
    <div class="modal-body">
      <div v-if="requestStatus?.viewing_details" class="vc-ticket">
        <span class="vc-ticket__icon" aria-hidden="true"><i class="ri-calendar-event-line"></i></span>
        <span>
          <b>{{ formatDate(requestStatus.viewing_details.date) }}</b>
          <span>{{ formatTime(requestStatus.viewing_details.time) }}</span>
        </span>
      </div>

      <div class="form-group">
        <label class="form-label">Why are you cancelling? <span class="text-danger">*</span></label>
        <div class="vc-reasons">
          <button
            v-for="reason in VIEWING_CANCEL_REASONS"
            :key="reason"
            type="button"
            :class="{ 'is-on': cancelReason === reason }"
            :disabled="cancellingSpecificRequest"
            @click="cancelReason = reason"
          >{{ reason }}</button>
        </div>
        <textarea 
          v-model="cancelReason"
          class="form-control"
          rows="4"
          placeholder="Why are you cancelling this viewing request?"
          :disabled="cancellingSpecificRequest"
          maxlength="255"
          required
          :class="{ 'is-invalid': cancelReason.length === 0 && cancellingSpecificRequest }"
        ></textarea>
        <div class="vc-count">
          <span class="vc-count__bar" aria-hidden="true"><i :style="{ transform: `scaleX(${Math.min(1, cancelReason.length / 255)})` }"></i></span>
          {{ cancelReason.length }}/255
        </div>
        <div v-if="cancelReason.length === 0 && cancellingSpecificRequest" class="invalid-feedback">
          Please provide a cancellation reason
        </div>
      </div>
      
    </div>
    
    <div class="modal-footer">
      <button 
        class="btn-modal btn-modal-secondary" 
        @click="closeCancelReasonModal"
        :disabled="cancellingSpecificRequest"
      >
        Keep viewing
      </button>
      <button 
        class="btn-modal btn-modal-danger" 
        @click="confirmCancelViewingRequest"
        :disabled="!cancelReason.trim() || cancellingSpecificRequest"
      >
        <i class="ri-calendar-cancel-line me-2"></i>
        {{ cancellingSpecificRequest ? 'Cancelling...' : 'Confirm Cancellation' }}
      </button>
    </div>
  </div>
</div>
<!-- Reject Listing Modal -->
<div v-if="showRejectDetailsModal" class="modal-overlay" @click="showRejectDetailsModal = false">
  <div class="modal-content" @click.stop style="max-width: 500px;">
    <div class="modal-header">
      <h5 class="text-white">Reject Listing</h5>
      <button class="modal-close" @click="showRejectDetailsModal = false">
        <i class="ri-close-line"></i>
      </button>
    </div>
    
    <div class="modal-body">
      <div class="alert alert-warning mb-3 d-flex">
        <i class="ri-alert-line me-2"></i>
        <span>This listing will be marked as rejected and the agent will be notified.</span>
      </div>
      
      <div class="form-group">
        <label class="form-label">Rejection Reason <span class="text-danger">*</span></label>
        <textarea 
          v-model="rejectReasonDetails"
          class="form-control"
          rows="4"
          placeholder="Please provide a detailed reason why this listing needs changes or is being rejected..."
          maxlength="255"
        ></textarea>
        <div class="char-counter mt-1">
          {{ rejectReasonDetails.length }}/255
        </div>
      </div>
      
      <!-- عرض معلومات القائمة للـ Preview -->
      <div class="listing-preview mt-3 p-2 bg-light rounded">
        <div class="d-flex gap-2 align-items-center">
          <img 
            :src="property?.main_image || '/default-image.jpg'" 
            class="rounded" 
            style="width: 50px; height: 50px; object-fit: cover;"
          />
          <div>
            <div class="fw-bold">{{ property?.reference_number || 'N/A' }}</div>
            <div class="small text-muted">{{ property?.area?.title || 'No area' }}</div>
            <div class="small fw-bold">AED {{ formatPrice(property?.price) }}</div>
          </div>
        </div>
      </div>
    </div>
    
    <div class="modal-footer">
      <button class="btn-modal btn-modal-secondary" @click="showRejectDetailsModal = false">
        Cancel
      </button>
      <button 
        class="btn-modal btn-modal-danger" 
        @click="confirmRejectListing"
        :disabled="!rejectReasonDetails.trim() || rejectingListing"
        style="background: #dc3545;color:#fff"
      >
        <i class="ri-close-circle-line me-2"></i>
        {{ rejectingListing ? 'Rejecting...' : 'Reject Listing' }}
      </button>
    </div>
  </div>
</div>
<!-- History Modal -->
<div v-if="showHistoryModal" class="modal-overlay" @click="showHistoryModal = false">
    <div class="modal-content history-modal" @click.stop style="max-width: 800px; max-height: 80vh;">
        <div class="modal-header">
            <div class="header-content">
                <i class="ri-history-line header-icon"></i>
                <div>
                    <h4 class="modal-title">Property History</h4>
                    <p class="modal-subtitle">Complete activity log for this listing</p>
                </div>
            </div>
            <button class="modal-close" @click="showHistoryModal = false">
                <i class="ri-close-line"></i>
            </button>
        </div>

        <div class="modal-body" style="overflow-y: auto; padding: 1.5rem;">
            <div v-if="loadingHistory" class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
            <div v-else-if="historyData.length === 0" class="text-center py-5 text-muted">
                <i class="ri-inbox-line" style="font-size: 48px;"></i>
                <p class="mt-2">No activity recorded yet.</p>
            </div>
            <div v-else class="history-timeline">
                <div
                    v-for="(item, index) in historyData"
                    :key="item.id"
                    class="history-item"
                    :class="{ 'history-item--first': index === 0 }"
                >
                    <div class="history-item-dot">
                        <i :class="getHistoryIcon(item.event)"></i>
                    </div>
                    <div class="history-item-content">
                        <div class="history-item-header">
                            <strong>{{ item.causer?.name || 'System' }}</strong>
                            <span class="history-item-time">{{ item.created_at_human }}</span>
                        </div>
                        <!-- عرض التعيينات بشكل مميز -->
                        <div v-if="item.assignment_changed" class="history-item-description">
                            <span v-if="item.old_agent_name && item.new_agent_name">
                                Assigned from <strong>{{ item.old_agent_name }}</strong> to <strong>{{ item.new_agent_name }}</strong>
                            </span>
                            <span v-else-if="item.new_agent_name">
                                Assigned to <strong>{{ item.new_agent_name }}</strong>
                            </span>
                            <span v-else-if="item.old_agent_name">
                                Unassigned from <strong>{{ item.old_agent_name }}</strong>
                            </span>
                            <span v-else>Agent assignment changed</span>
                        </div>
                        <div v-else class="history-item-description"  v-html="item.description"></div>
                        <!-- عرض التغييرات الأخرى -->
                        <!-- <div v-if="item.properties && item.properties.attributes && !item.assignment_changed" class="history-item-changes">
                            <span v-for="(value, key) in item.properties.attributes" :key="key" class="badge bg-light me-1">
                                {{ key }}: {{ value }}
                            </span>
                        </div> -->
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-footer">
            <button class="btn-close-modal" @click="showHistoryModal = false">Close</button>
        </div>
    </div>
</div>
    <Teleport to="body">
      <MobilePropertyAgentBar
        v-if="isMobileViewport && property && property.agent && !onlyShow"
        :agent="property.agent"
        :can-chat="canUsePropertyChat"
        :show-actions="true"
        @chat="openChatWithAgent"
        @actions="openMobilePropertyActions"
        @profile="goToAgentDetails(property.agent.id)"
      />
      <div
        v-else-if="isMobileViewport && property && !onlyShow"
        class="ps-action-dock"
      >
        <button type="button" class="ps-action-dock__btn" @click.stop="openMobilePropertyActions">
          Property Action
          <i class="ri-arrow-up-s-line" aria-hidden="true"></i>
        </button>
      </div>
    </Teleport>

    <Teleport to="body">
      <div v-if="isMobileViewport && pfSheet" class="pf-sheet" @click.self="closePfSheet">
        <div class="pf-sheet__panel" role="dialog" aria-modal="true">
          <div class="pf-sheet__head">
            <h3>{{ pfSheetTitle }}</h3>
            <button type="button" class="pf-sheet__close" aria-label="Close" @click="closePfSheet">
              <i class="ri-close-line"></i>
            </button>
          </div>
          <div class="pf-sheet__body">
            <div v-if="pfSheet === 'details'" class="pf-rows">
              <div v-for="row in mobileDetailRows" :key="'sheet-' + row.label" class="pf-row">
                <span class="pf-row__label"><i :class="row.icon"></i>{{ row.label }}</span>
                <span class="pf-row__value">{{ row.value }}</span>
              </div>
            </div>
            <p v-else-if="pfSheet === 'description'" class="pf-sheet__text">{{ property.comment }}</p>
            <div v-else-if="pfSheet === 'amenities'" class="pf-amenities pf-amenities--sheet">
              <span v-for="feature in additionalFeaturesList" :key="'all-' + feature" class="pf-amenity">
                <i class="ri-checkbox-circle-line"></i>{{ feature }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </Teleport>

    <Teleport to="body">
      <MobilePropertyActionsSheet
        v-if="isMobileViewport && mobilePropertyActionsOpen && property && !onlyShow"
        @close="closeMobilePropertyActions"
      >
        <PropertyActionsMenuContent
          variant="sheet"
          :property="property"
          :request-status="requestStatus"
          :can-approve-listings="canApproveListings"
          :can-generate-offer="canGenerateOffer"
          :can-show-offers="canShowOffers"
          :can-delete-property="canDeleteProperty"
          :can-edit-property="canEditProperty"
          :can-toggle-active="canToggleActive"
          :can-assign-agent="canAssignAgent"
          :can-use-property-chat="canUsePropertyChat"
          :can-mark-as-converted="canMarkAsConverted"
          :is-property-owner="isPropertyOwner"
          :loading-request="loadingRequest"
          :cancelling-request="cancellingRequest"
          :cancelling-specific-request="cancellingSpecificRequest"
          :format-date="formatDate"
          :format-time="formatTime"
          v-on="propertyMenuHandlers"
        />
      </MobilePropertyActionsSheet>
    </Teleport>

    <ProfilePopup
      v-if="agentProfileOpen && agentProfileId"
      v-model="agentProfileOpen"
      :user-id="agentProfileId"
    />
  </template>
</template>

<script>
import { ref, onMounted, onUnmounted, getCurrentInstance, computed, watch, nextTick } from 'vue';
import { isSwitchedSession } from '@/composables/useImpersonation.js';
import { nationalityNames } from '@/utils/nationalities';
import { nocVatAmount } from '@/utils/dealCostRules';
import { markKanbanReady } from '@/composables/useKanbanReady.js'
import { useMobileNavigation } from '@/composables/useMobileNavigation.js';
import { hidesBedsBaths } from '@/composables/listingPropertyType';
import MobilePropertyGallery from '@/components/listings/MobilePropertyGallery.vue';
import MobilePropertyAgentBar from '@/components/listings/MobilePropertyAgentBar.vue';
import MobilePropertyActionsSheet from '@/components/listings/MobilePropertyActionsSheet.vue';
import PropertyActionsMenuContent from '@/components/listings/PropertyActionsMenuContent.vue';
import PropertyAgentUpdatesPanel from '@/components/alllisting/PropertyDetails/PropertyAgentUpdatesPanel.vue';
import PropertyApprovedViewingsPanel from '@/components/alllisting/PropertyDetails/PropertyApprovedViewingsPanel.vue';
import ProfilePopup from '@/components/kanban/shared/ProfilePopup.vue';
// import lastSlideBgImg from '@/assets/images/lastslide-bg.png';

import { useRoute, useRouter } from 'vue-router';
import api from '@/plugins/axios';
import Swal from 'sweetalert2';
import vSelect from "vue-select";
import "vue-select/dist/vue-select.css";
import PaymentDetailsSection from '@/components/payment-plans/PaymentDetailsSection.vue';
import ListingPartyStep from './ListingPartyStep.vue';
import { LISTING_FEATURE_LABELS } from '@/config/listingFeatures';
import { isBuildingType } from '@/composables/listingBuilding';
import { useBrand } from '@/composables/useBrand';
import { hideRequestSending, playRequestSentFx, showRequestSending } from '@/utils/requestSentFx';
import { cancelConfirmOptions, ensureCancelRequestStyles, VIEWING_CANCEL_REASONS } from '@/utils/cancelRequestUi';
import ViewingSlotPicker from '@/components/shared/ViewingSlotPicker.vue';

  const starIcon = '/assets/images/star.png';


export default {
  name: "PropertyDetails",
   components: {
    ViewingSlotPicker,
    vSelect,
    PaymentDetailsSection,
    ListingPartyStep,
    MobilePropertyGallery,
    MobilePropertyAgentBar,
    MobilePropertyActionsSheet,
    PropertyActionsMenuContent,
    PropertyAgentUpdatesPanel,
    PropertyApprovedViewingsPanel,
    ProfilePopup,
  },
  props: {
    // When set, the component is rendered inside a popup (PropertyDetailsModal)
    // instead of the /property-details/:id route.
    listingId: { type: [Number, String], default: null },
    // Match Studio renders this off-screen only to call buildOfferPdf(): loads the property,
    // skips the page UI and everything else the page does on load.
    offerOnly: { type: Boolean, default: false },
  },
  emits: ['deleted'],
  data() {
    return {};
  },
  setup(props, { emit }) {

        const propertyIcon = '/assets/icons/property-icon.svg';
  const bedIcon = '/assets/icons/bedroom-icon.svg';
  const bathIcon = '/assets/icons/bathroom-icon.svg';
  const sqftIcon = '/assets/icons/area-size.svg';

// Offer PDF assets: OIA keeps exact legacy paths; Luxvant uses GM logos from brand config.
const offerBrand = useBrand();
const logo = offerBrand.isLuxvant
  ? (offerBrand.logos.primary_png || offerBrand.logos.primary)
  : '/assets/images/oiaLogo.jpg';
const pnglogo = offerBrand.isLuxvant
  ? (offerBrand.logos.primary_png || offerBrand.logos.primary)
  : '/assets/images/pngLogo.png';
const locationIcon  =  '/assets/images/Location.png';
const OiaLogo = offerBrand.isLuxvant
  ? (offerBrand.logos.on_dark || offerBrand.logos.primary_png)
  : '/assets/images/LogoWhite.png';
// Luxvant's logo is wide (≈3.25:1) while OIA's is ≈1.43:1, so a fixed OIA width made it
// tiny and different per page. Luxvant gets one width on every page; OIA is unchanged.
const LUX_OFFER_LOGO_W_MM = 24;
const LUX_OFFER_LOGO_RATIO = 1024 / 315;
const offerLogoCss = (oiaWidthMm, oiaExtra = '') => (offerBrand.isLuxvant
  ? `width:${LUX_OFFER_LOGO_W_MM}mm !important; height:auto !important; display:block !important;`
  : `width:${oiaWidthMm}mm !important;${oiaExtra} display:block !important;`);
const offerCompanyName = offerBrand.isLuxvant
  ? (offerBrand.companyName || 'Luxvant Properties')
  : 'Oia Properties';
const brandCompanyShort = offerBrand.isLuxvant
  ? (offerBrand.companyNameShort || 'LUXVANT')
  : 'OIA';
const brandCompanyFull = offerBrand.isLuxvant
  ? (offerBrand.companyName || 'Luxvant Properties')
  : 'OIA Properties';

// OIA keeps the existing last-slide art; Luxvant uses a solid emerald panel (no OIA artwork).
const LastSlide_bg = offerBrand.isLuxvant
  ? ('data:image/svg+xml,' + encodeURIComponent(
      '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"><rect fill="#003c38" width="16" height="16"/></svg>'
    ))
  : '/assets/images/lastslide-bg.png';

    const { isMobileViewport } = useMobileNavigation();

    const propertySidebarColRef = ref(null);
    const propertySidebarStickyRef = ref(null);
    const propertySidebarAgentRef = ref(null);
    const propertyActionsPanelRef = ref(null);
    const propertySidebarUpdatesRef = ref(null);
    const propertySidebarSpacerRef = ref(null);
    let propertySidebarScrollRoots = [];
    let propertySidebarResizeObserver = null;
    let propertySidebarSyncRaf = null;

    // CSS sticky needs the aside as tall as the left column. No fixed pin / no nested scroll.
    const resetPropertySidebarStyles = (pin, spacer, col) => {
      if (pin) {
        pin.classList.remove(
          'is-sidebar-fixed',
          'is-sidebar-at-bottom',
          'is-sidebar-pinned',
          'is-sidebar-pinned-bottom'
        );
        pin.style.cssText = '';
      }
      if (spacer) spacer.style.height = '0px';
      if (col) col.style.minHeight = '';
    };

    const syncPropertySidebarPosition = () => {
      const col = propertySidebarColRef.value;
      const pin = propertySidebarStickyRef.value;
      const spacer = propertySidebarSpacerRef.value;

      if (!col || isMobileViewport.value) {
        resetPropertySidebarStyles(pin, spacer, col);
        return;
      }

      if (spacer) spacer.style.height = '0px';

      const main = col.closest('.ps-layout')?.querySelector('.ps-main');
      const mainH = main ? Math.max(main.scrollHeight, main.offsetHeight) : 0;
      col.style.minHeight = mainH > 0 ? `${mainH}px` : '';

      if (!pin) return;

      // Pinned by hand rather than position: sticky — sticky silently breaks when any
      // layout ancestor has overflow other than visible, and the app shell sets
      // overflow-x: hidden (crm-background.css). This works on the page and in the modal.
      const scroller = col.closest('.pdm-body');
      const scrollerRect = scroller?.getBoundingClientRect();
      // Full page: stay below the app top bar while it's on screen (it scrolls away
      // in some layouts and stays put in others — its rect covers both).
      const topBarBottom = scroller
        ? 0
        : (document.querySelector('#app main.dashboard-main > .navbar-header')?.getBoundingClientRect().bottom ?? 0);
      const viewTop = scrollerRect
        ? Math.max(0, scrollerRect.top)
        : Math.max(0, topBarBottom > 0 ? topBarBottom + 12 : 0);
      const viewBottom = scrollerRect
        ? Math.min(window.innerHeight, scrollerRect.bottom)
        : window.innerHeight;
      // Never taller than the visible area (or the modal): the agent card keeps its size and
      // the viewings / agent updates lists scroll inside (see .sidebar-sticky-container CSS).
      // With Property Action open those sections are pushed below the menu instead, and the
      // whole block scrolls. !important: the actions-open rules set max-height/overflow with it.
      pin.style.setProperty('max-height', `${Math.max(0, Math.floor(viewBottom - viewTop))}px`, 'important');
      if (showActionsDropdown.value) {
        pin.style.setProperty('overflow-y', 'auto', 'important');
      } else {
        pin.style.removeProperty('overflow-y');
        pin.scrollTop = 0;
      }
      const colRect = col.getBoundingClientRect();
      const pinH = pin.offsetHeight;
      const maxShift = Math.max(0, colRect.height - pinH);
      // Fits on screen: hold it at the top. Taller than the screen: let it scroll until
      // its bottom is visible, then hold it there — except while Property Action is open:
      // the menu opens in place at the top and viewings / agent updates are pushed down.
      const holdAtTop = showActionsDropdown.value || pinH <= viewBottom - viewTop;
      const target = holdAtTop
        ? viewTop - colRect.top
        : viewBottom - pinH - colRect.top;
      const shift = Math.round(Math.min(Math.max(target, 0), maxShift));

      // While held, use position: fixed so the browser keeps it still during the scroll
      // itself — a transform is only applied after each scroll frame and visibly lags.
      // At the bottom of the column it goes back into the flow and stops there.
      // !important: crm-background.css / PropertyDetailsModal.vue set position/top with it.
      if (target > 0 && target < maxShift) {
        pin.style.setProperty('position', 'fixed', 'important');
        pin.style.setProperty('top', `${Math.round(colRect.top + target)}px`, 'important');
        pin.style.left = `${Math.round(colRect.left)}px`;
        pin.style.width = `${Math.round(colRect.width)}px`;
        pin.style.transform = '';
      } else {
        pin.style.removeProperty('position');
        pin.style.removeProperty('top');
        pin.style.left = '';
        pin.style.width = '';
        pin.style.transform = shift > 0 ? `translateY(${shift}px)` : '';
      }
    };

    const schedulePropertySidebarSync = () => {
      if (propertySidebarSyncRaf) {
        cancelAnimationFrame(propertySidebarSyncRaf);
      }
      propertySidebarSyncRaf = requestAnimationFrame(() => {
        propertySidebarSyncRaf = null;
        syncPropertySidebarPosition();
      });
    };

    const bindPropertySidebarScroll = () => {
      window.addEventListener('resize', schedulePropertySidebarSync, { passive: true });
      // Capture phase catches scrolling on the window and on any inner scroller
      // (modal .pdm-body, app shell), whichever one actually scrolls. Synced directly
      // (not via rAF) so switching between fixed and in-flow lands in the same frame.
      document.addEventListener('scroll', syncPropertySidebarPosition, { passive: true, capture: true });
      propertySidebarScrollRoots = [document];
      if (typeof ResizeObserver !== 'undefined') {
        propertySidebarResizeObserver = new ResizeObserver(schedulePropertySidebarSync);
        const main = propertySidebarColRef.value?.closest('.ps-layout')?.querySelector('.ps-main');
        if (main) propertySidebarResizeObserver.observe(main);
        if (propertySidebarStickyRef.value) {
          propertySidebarResizeObserver.observe(propertySidebarStickyRef.value);
        }
      }
      schedulePropertySidebarSync();
      setTimeout(schedulePropertySidebarSync, 300);
    };

    const unbindPropertySidebarScroll = () => {
      window.removeEventListener('resize', schedulePropertySidebarSync);
      propertySidebarScrollRoots.forEach((root) =>
        root.removeEventListener('scroll', syncPropertySidebarPosition, { capture: true })
      );
      propertySidebarScrollRoots = [];
      propertySidebarResizeObserver?.disconnect();
      propertySidebarResizeObserver = null;
      resetPropertySidebarStyles(
        propertySidebarStickyRef.value,
        propertySidebarSpacerRef.value,
        propertySidebarColRef.value
      );
    };
    const route = useRoute();
    const router = useRouter();
    const { proxy } = getCurrentInstance();
    const isEmbedded = computed(() => props.listingId !== null && props.listingId !== undefined && props.listingId !== '');
    const currentListingId = computed(() => (isEmbedded.value ? props.listingId : route.params?.id));
    

    
    const property = ref(null);
    const loading = ref(true);
    const error = ref(null);
    const currentMainImage = ref(null);
    const galleryMainIndex = ref(0);
    const chatMessage = ref("");
    const showLightbox = ref(false);
    const currentImageIndex = ref(0);
    const loadingRequest = ref(false);
    const cancellingRequest = ref(false);
    const requestStatus = ref({
      unit_number_status: null,
      owner_info_status: null,
      created_at: null,
      responded_at: null,
      unit_number_requested_at: null,
      owner_info_requested_at: null,
      unit_number_approved_at: null,
      owner_info_approved_at: null,
      unit_number_rejected_at: null,
      owner_info_rejected_at: null
    });
    const showOwnerDetailsModal = ref(false);
    const showChatPopup = ref(false);
    const chatAgent = ref(null);
    const chatListingId = ref(null);
    const showFloorPlanSlider = ref(false);
    const currentFloorPlanIndex = ref(0);
    
    // Comments system variables
    const comments = ref([]);
    const commentsStats = ref(null);
    const loadingComments = ref(false);
    const submittingComment = ref(false);
    const newComment = ref({
      text: '',
      rating: 0
    });
    const activeReply = ref(null);
    const replyText = ref('');
    const editingComment = ref(null);

    // Echo listeners
    const echoListeners = ref([]);

    // Dropdown and Modal variables
    const showActionsDropdown = ref(false);
    const showAssignAgentModal = ref(false);
    const selectedAgentId = ref('');
    const assignmentNotes = ref('');
    const assigningAgent = ref(false);
    const availableAgents = ref([]);
    
  const selectedSoldByAgent = ref(null);
  const availableAgentsForSoldBy = ref([]);
  const loadingAgentsForSoldBy = ref(false);
  const submittedOtherCompany = ref(false);
// أضف هذه المتغيرات الجديدة
const showRejectDetailsModal = ref(false);
const rejectReasonDetails = ref('');
const rejectingListing = ref(false);

// The API decides per listing (Dubai listings → Dubai branch admin; others → listing team).
const canApproveListings = computed(() => {
  if (typeof property.value?.can_approve === 'boolean') return property.value.can_approve;

  const currentUser = getCurrentUser();
  if (!currentUser) return false;

  const isManagerWithListingTeam = (currentUser.roles?.includes('manager') || currentUser.roles?.includes('team_lead'))&& currentUser?.is_listing_team;

  const isSuperAdminUser = currentUser.roles?.includes('super_admin') ;
  return isManagerWithListingTeam || isSuperAdminUser;
});

// Set Active/Inactive: same rule as approve (listing-team manager/team_lead) plus
// whatever ListingResource already grants edit rights to (agent, added_by, etc.).
const canToggleActive = computed(() => canEditProperty.value || canApproveListings.value);

const approveListing = async () => {
  const result = await Swal.fire({
    title: 'Approve Listing?',
    text: 'Are you sure you want to approve this listing? It will become visible to all users.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: '#28a745',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, Approve',
    cancelButtonText: 'Cancel'
  });

  if (!result.isConfirmed) return;

  try {
    const response = await api.patch(`/listings/properties/${property.value.id}/approve`);
    
    if (response.data.status) {
      // تحديث الحالة المحلية
      property.value.approved = true;
      property.value.approval_status = 'approved';
      
      proxy.$showNotification('Listing approved successfully!', 'success');
      closeActionsDropdown();
      
      // إعادة تحميل البيانات
      await fetchProperty();
    }
  } catch (error) {
    console.error('Error approving listing:', error);
    proxy.$showNotification(
      error.response?.data?.message || 'Failed to approve listing',
      'error'
    );
  }
};

const openRejectFromDetailsModal = () => {
  rejectReasonDetails.value = '';
  showRejectDetailsModal.value = true;
  closeActionsDropdown();
};

const confirmRejectListing = async () => {
  if (!rejectReasonDetails.value.trim()) {
    proxy.$showNotification('Please provide a reason for rejection', 'warning');
    return;
  }
  
  try {
    rejectingListing.value = true;
    
    const response = await api.patch(`/listings/properties/${property.value.id}/reject`, {
      reason: rejectReasonDetails.value
    });
    
    if (response.data.status) {
      // تحديث الحالة المحلية
      property.value.approved = false;
      property.value.approval_status = 'rejected';
      
      proxy.$showNotification('Listing has been rejected and the agent has been notified.', 'success');
      showRejectDetailsModal.value = false;
      
      // إعادة تحميل البيانات
      await fetchProperty();
    }
  } catch (error) {
    console.error('Error rejecting listing:', error);
    proxy.$showNotification(
      error.response?.data?.message || 'Failed to reject listing',
      'error'
    );
  } finally {
    rejectingListing.value = false;
  }
};
 // في setup()
const isAnotherAgentSelected = computed(() => {
    // للبيع
    if (soldByChoice.value === 'another_agent') return true;
    // للإيجار
    if (rentedByChoice.value === 'another_agent') return true;
    return false;
});

const confirmCancelViewingRequest = async () => {
  if (!cancelReason.value.trim()) {
    proxy.$showNotification('Please provide a cancellation reason', 'warning');
    return;
  }

  try {
    cancellingSpecificRequest.value = true;
    
    const response = await api.post(`/listings/access-requests/${property.value.id}/cancel`, {
      request_type: 'viewing',
      reason: cancelReason.value
    });
    
    if (response.data.status) {
      proxy.$showNotification('Viewing request cancelled successfully!', 'success');
      
      // Update viewing status
      requestStatus.value.viewing_status = null;
      requestStatus.value.viewing_details = null;
      
      await fetchRequestStatus();
      
      // Close modal
      closeCancelReasonModal();
      closeActionsDropdown();
    }
  } catch (err) {
    handleApiError(err, 'Failed to cancel viewing request');
  } finally {
    cancellingSpecificRequest.value = false;
  }
};
const confirmCancelRequest = async () => {

  try {
    cancellingSpecificRequest.value = true;
    
    const response = await api.post(`/listings/access-requests/${property.value.id}/cancel`, {
      request_type: cancelRequestType.value,
      reason: cancelReason.value,
      priority: cancellationPriority.value || 'normal'
    });
    
    if (response.data.status) {
      proxy.$showNotification('Request cancelled successfully!', 'success');
      
      if (cancelRequestType.value === 'unit_number') {
        requestStatus.value.unit_number_status = null;
      } else if (cancelRequestType.value === 'owner_data') {
        requestStatus.value.owner_info_status = null;
      } else if (cancelRequestType.value === 'viewing') {
        requestStatus.value.viewing_status = null;
        requestStatus.value.viewing_details = null;
      }
      
      await fetchRequestStatus();
      
      closeCancelReasonModal();
      closeActionsDropdown();
    }
  } catch (err) {
    handleApiError(err, 'Failed to cancel request');
  } finally {
    cancellingSpecificRequest.value = false;
  }
};
    // Computed properties
const hasRejectionReason = computed(() => {
  console.log('🔍 hasRejectionReason computed called');
  console.log('  - property.value exists?', !!property.value);
  console.log('  - rejection_reason:', property.value?.rejection_reason);
  console.log('  - approved:', property.value?.approved);
  
  const hasReason = property.value?.rejection_reason && 
                    property.value?.rejection_reason.trim() !== '' && property.value.status =='draft';
  
  console.log('  - Result:', hasReason);
  return hasReason;
});
/** "2,500 Sq Ft" when the listing has a plot size (villa / townhouse / twinhouse / duplex), else ''. */
const plotSizeLabel = computed(() => {
  const n = Number(property.value?.plot_size);
  if (!Number.isFinite(n) || n <= 0) return '';
  return `${new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(n)} Sq Ft`;
});

const isBuildingProperty = computed(() => isBuildingType(property.value?.property_type));

const floorsLabel = computed(() => {
  const n = Number(property.value?.number_of_floors);
  return n > 0 ? `${n} ${n === 1 ? 'Floor' : 'Floors'}` : '';
});

// Waiting for approval (not rejected). Shown only to the listing's own agent,
// listing-team managers/team leads, and super admins.
const needsApproval = computed(() => {
  const p = property.value;
  if (!p || !p.status) return false;
  if (p.approved) return false;

  const user = getCurrentUser();
  if (!user) return false;
  const roles = user.roles || [];
  const agentId = p.agent?.id ?? p.agent_id;
  const isListingAgent = agentId != null && Number(agentId) === Number(user.id);
  const isListingTeamLead = (roles.includes('manager') || roles.includes('team_lead')) && user.is_listing_team;
  if (!isListingAgent && !isListingTeamLead && !roles.includes('super_admin')) return false;

  if (['converted', 'rented','draft'].includes(p.status)) return false;
  return !(p.rejection_reason && p.rejection_reason.trim() !== '');
});
const rejectionDetails = computed(() => {
  if (!hasRejectionReason.value) return null;
  
  return {
    reason: property.value.rejection_reason,
    rejected_by: property.value.rejected_by_name || property.value.rejected_by,
    rejected_at: property.value.rejected_at,
    rejected_by_user: property.value.rejected_by_user
  };
});

const formatRejectionDate = (dateString) => {
  if (!dateString) return '';
  const date = new Date(dateString);
  return date.toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  });
};
    // The backend (getListingData()'s visibility gate) is the actual authority — if the
    // API returned this listing at all, the caller is already allowed to see it (either
    // it's published/converted/rented+approved, or they're the owner/privileged). `status`
    // is only exposed to the owner/privileged roles now, so a client-side re-check can no
    // longer reliably re-derive "publicly visible" from it without false-blocking everyone
    // else who legitimately can view it.
    const checkAccessAndRedirect = () => {
      if (!property.value) return false;
      return !!getCurrentUser();
    };
    const isPropertyOwner = computed(() => {
      return property.value?.is_owner || false;
    });

    const canEditProperty = computed(() => {
      return property.value?.user_permissions?.can_edit || false;
    });
    const canShowOffers = computed(() => {
      return property.value?.user_permissions?.show_offers || false;
    });
      const canGenerateOffer = computed(() => {
      // Backend permission must allow it, AND the listing must be in the
      // fully "active + published" state — same gate used by the backend
      // listings query:
      //   is_active = true
      //   status NOT IN ( 'draft')
      //   is_archived = false
      //   approved = true
      const p = property.value;
      if (!p) return false;


      const blockedStatuses = [ 'draft'];
      return !!p.is_active
        && !blockedStatuses.includes(p.status)
        && !p.is_archived
        && !!p.approved;
    });

    const canDeleteProperty = computed(() => {
      return property.value?.user_permissions?.can_delete || false;
    });

    const canEditOrDelete = computed(() => {
      return canEditProperty.value || canDeleteProperty.value;
    });
// Single source of truth — see resources/js/config/listingFeatures.js.
// Reading `additional_features_labels` off the API takes priority so any
// new key added to ListingResource::FEATURE_LABELS shows up here without
// the frontend needing a code change.
const additionalFeaturesList = computed(() => {
  const data = property.value?.additional_features;
  if (!data) return [];

  const labels = property.value?.additional_features_labels || LISTING_FEATURE_LABELS;
  const isTruthy = (v) => v === true || v === 1 || v === '1';

  // Render order: keys present in the shared list first (preserves grouping),
  // then any extra keys the backend sent that we don't have a label for.
  const orderedKeys = Object.keys(labels);
  const extraKeys = Object.keys(data).filter((k) => !orderedKeys.includes(k));

  return [...orderedKeys, ...extraKeys]
    .filter((key) => isTruthy(data[key]))
    .map((key) => labels[key] || key);
});

const hasAdditionalFeatures = computed(() => {
  const result = additionalFeaturesList.value.length > 0;
  console.log('🔍 hasAdditionalFeatures:', result, 'length:', additionalFeaturesList.value.length);
  return result;
});
    const hasMortgageInfo = computed(() => {
      if (!property.value) return false;
      // Mortgage doesn't apply to under-construction units — hide the whole block.
      if (property.value.completion_status === 'Under Construction') return false;
      return property.value.mortgage_status ||
             property.value.mortgage_amount ||
             property.value.occupancy_status ||
             property.value.rent_amount ||
             property.value.rent_expiry_date ||
             property.value.mortgage_comment;
    });

    const parseListArray = (raw) => {
      if (Array.isArray(raw)) return raw;
      if (typeof raw === 'string' && raw.trim() !== '') {
        try {
          const parsed = JSON.parse(raw);
          return Array.isArray(parsed) ? parsed : [];
        } catch {
          return [];
        }
      }
      return [];
    };

    const hasPaymentDetails = computed(() => {
      if (!property.value) return false;
      if (String(property.value.listing_status ?? '').trim().toLowerCase() === 'rent') return false;

      const completionStr = String(property.value.completion_status ?? '')
        .trim().toLowerCase().replace(/_/g, ' ');
      const isUnderConstruction = completionStr === 'under construction' || completionStr === 'off plan';
      
      // ✅ للـ Under Construction: تحتاج installments و original_price
      if (isUnderConstruction) {
        const pb = parseListArray(property.value.payment_breakdown);
        const hasInstallments = pb.length > 0;
        const hasOriginalPrice = Number(property.value.original_price || 0) > 0;
        return hasInstallments && hasOriginalPrice;
      }
      
      // ✅ للـ Completed: يظهر دائماً إذا كان هناك تكاليف (حتى لو كانت افتراضية)
      // أو إذا كان هناك original_price
      const hasOriginalPrice = Number(property.value.original_price || 0) > 0;
      const hasAssignmentCosts = property.value.assignment_expense_lines && 
                                property.value.assignment_expense_lines.length > 0;
      // hasOriginalPrice ||
      return  hasAssignmentCosts;
    });

    const canRequestUnitNumber = computed(() => {
      if (isPropertyOwner.value) return false;
      const status = requestStatus.value?.unit_number_status;
      return status !== 'pending' && status !== 'approved';
    });

    const canRequestOwnerInfo = computed(() => {
      if (isPropertyOwner.value) return false;
      const status = requestStatus.value?.owner_info_status;
      return status !== 'pending' && status !== 'approved';
    });
const showViewingModal = ref(false);
const submittingViewing = ref(false);
const viewingRequest = ref({
  date: '',
  time: '',

});

const timeSlots = ref([
  { value: '09:00', label: '09:00 AM' },
  { value: '10:00', label: '10:00 AM' },
  { value: '11:00', label: '11:00 AM' },
  { value: '12:00', label: '12:00 PM' },
  { value: '13:00', label: '01:00 PM' },
  { value: '14:00', label: '02:00 PM' },
  { value: '15:00', label: '03:00 PM' },
  { value: '16:00', label: '04:00 PM' },
  { value: '17:00', label: '05:00 PM' },
  { value: '18:00', label: '06:00 PM' },
  { value: '19:00', label: '07:00 PM' },
  { value: '20:00', label: '08:00 PM' },
  { value: '21:00', label: '09:00 PM' },
  { value: '22:00', label: '10:00 PM' },
  { value: '23:00', label: '11:00 PM' },
  { value: '00:00', label: '12:00 AM' },
]);

const today = computed(() => {
  return new Date().toISOString().split('T')[0];
});

const openViewingModal = () => {
  viewingRequest.value = {
    date: '',
    time: '',
 
  };
  ensureCancelRequestStyles();
  showViewingModal.value = true;
  closeActionsDropdown();
};

const submitViewingRequest = async () => {
  try {
    submittingViewing.value = true;
    showRequestSending('viewing');
    
    const response = await api.post(`/listings/access-requests/${property.value.id}/request`, {
      request_type: 'viewing',
      reason: `Request for property viewing${viewingRequest.value.notes ? ': ' + viewingRequest.value.notes : ''}`,
      viewing_date: viewingRequest.value.date,
      viewing_time: viewingRequest.value.time,
      viewing_type: viewingRequest.value.type,
      viewing_notes: viewingRequest.value.notes
    });
    
    if (response.data.status) {
      proxy.$showNotification('Viewing request submitted successfully!', 'success');
      playRequestSentFx('viewing', {
        agent: property.value?.agent?.name,
        place: property.value?.area?.area_title || property.value?.area?.title || property.value?.title,
        when: [viewingRequest.value.date, viewingRequest.value.time].filter(Boolean).join(' '),
        listingId: property.value?.id,
      });
      
      await fetchRequestStatus();
      
      showViewingModal.value = false;
      closeActionsDropdown();
    }
  } catch (err) {
    handleApiError(err, 'Failed to submit viewing request');
  } finally {
    hideRequestSending();
    submittingViewing.value = false;
  }
};

const formatDate = (dateString) => {
  if (!dateString) return '';
  const date = new Date(dateString);
  return date.toLocaleDateString('en-US', {
    weekday: 'short',
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  });
};

const formatTime = (timeString) => {
  if (!timeString) return '';
  const [hours, minutes] = timeString.split(':');
  const hour = parseInt(hours);
  const ampm = hour >= 12 ? 'PM' : 'AM';
  const hour12 = hour % 12 || 12;
  return `${hour12}:${minutes} ${ampm}`;
};

const canRequestViewing = computed(() => {
  if (isPropertyOwner.value) return false;
  const status = requestStatus.value?.viewing_status;
  return status !== 'pending' && status !== 'approved';
});


const cancelViewingRequest = async () => {
  await cancelRequest('viewing');
};


  const fetchRequestStatus = async () => {
      try {
        const response = await api.get(`/listings/access-requests/status/${currentListingId.value}`);
        if (response.data.status) {
          requestStatus.value = {
            ...response.data.data,
            unit_number_requested_at: response.data.data.unit_number_requested_at 
              ? formatDateTime(response.data.data.unit_number_requested_at)
              : null,
            owner_info_requested_at: response.data.data.owner_info_requested_at 
              ? formatDateTime(response.data.data.owner_info_requested_at)
              : null,
            unit_number_approved_at: response.data.data.unit_number_approved_at 
              ? formatDateTime(response.data.data.unit_number_approved_at)
              : null,
            owner_info_approved_at: response.data.data.owner_info_approved_at 
              ? formatDateTime(response.data.data.owner_info_approved_at)
              : null,
             viewing_requested_at: response.data.data.viewing_requested_at 
              ? formatDateTime(response.data.data.viewing_requested_at)
              : null,
            viewing_approved_at: response.data.data.viewing_approved_at 
              ? formatDateTime(response.data.data.viewing_approved_at)
              : null,
              };
          console.log('✅ Request status loaded:', requestStatus.value);
        } else {
          requestStatus.value = {
            unit_number_status: null,
            owner_info_status: null,
            unit_number_requested_at: null,
            owner_info_requested_at: null,
            unit_number_approved_at: null,
            owner_info_approved_at: null,
            unit_number_rejected_at: null,
            owner_info_rejected_at: null,
            created_at: null,
            responded_at: null,
            viewing_requested_at:null,
            viewing_approved_at:null,
          };
        }
      } catch (err) {
        console.error('Error fetching request status:', err);
        requestStatus.value = {
          unit_number_status: null,
          owner_info_status: null,
          unit_number_requested_at: null,
          owner_info_requested_at: null,
          unit_number_approved_at: null,
          owner_info_approved_at: null,
          unit_number_rejected_at: null,
          owner_info_rejected_at: null,
          created_at: null,
          responded_at: null
        };
      }
    };

    const hasOwnerDocuments = computed(() => {
      const owner = getOwnerDataForModal();
      if (!owner) return false;
      return owner.id_front_path || owner.id_back_path || owner.passport_copy_path || owner.visa_copy_path ||
             owner.id_front_url || owner.id_back_url || owner.passport_copy_url || owner.visa_copy_url;
    });

  // Floor Plan Methods
const openFloorPlanSlider = (index) => {
  if (!property.value?.floor_plans || property.value.floor_plans.length === 0) {
    Swal.fire({
      title: 'No Floor Plans',
      text: 'No floor plans available for this property.',
      icon: 'warning',
      confirmButtonColor: 'var(--color-primary)'
    });
    return;
  }
  currentFloorPlanIndex.value = index;
  showFloorPlanSlider.value = true;
  document.body.style.overflow = 'hidden';
};

const closeFloorPlanSlider = () => {
  showFloorPlanSlider.value = false;
  document.body.style.overflow = 'auto';
};

const nextFloorPlan = () => {
  if (property.value?.floor_plans && currentFloorPlanIndex.value < property.value.floor_plans.length - 1) {
    currentFloorPlanIndex.value++;
  }
};

const prevFloorPlan = () => {
  if (currentFloorPlanIndex.value > 0) {
    currentFloorPlanIndex.value--;
  }
};

const setCurrentFloorPlan = (index) => {
  currentFloorPlanIndex.value = index;
};

const handleFloorPlanError = (event) => {
  event.target.src = '/default-floor-plan.jpg';
  event.target.style.objectFit = 'contain';
};
const getCurrentUser = () => {
  try {
    const userData = localStorage.getItem('user');
    return userData ? JSON.parse(userData) : null;
  } catch (error) {
    console.error('Error getting user from localStorage:', error);
    return null;
  }
};

// Authentication computed
const isAuthenticated = computed(() => {
  return getCurrentUser() !== null;
});

// New computed properties for dropdown actions
const canAssignAgent = computed(() => {
  return property.value?.user_permissions?.can_assign_agent || false;
});

const canUsePropertyChat = computed(() => {
  // Hide "Chat with agent" while signed in through "Switch account".
  if (isSwitchedSession.value) return false
  const userRoles = Array.isArray(getCurrentUser()?.roles) ? getCurrentUser().roles : [];
  return true
  return userRoles.includes('super_admin') ;

});

const onlyShow = computed(() => {
  const userRoles = Array.isArray(getCurrentUser()?.roles) ? getCurrentUser().roles : [];
  return userRoles.includes('only show listings') ;

});

const mobileGalleryBadges = computed(() => {
  const p = property.value;
  if (!p) return [];
  const badges = [];
  if (p.listing_status === 'sale') badges.push('For Sale');
  else if (p.listing_status === 'rent') badges.push('For Rent');
  if (p.completion_status === 'Under Construction') badges.push('Off-Plan');
  else if (p.completion_status === 'Completed') badges.push('Ready');
  if (p.is_hot_deal === 'Yes') badges.push('Hot Deal');
  if (needsApproval.value) badges.push('Needs Approval');
  return badges;
});

/** Status chips next to the mobile price (Published + For Sale/Rent). */
const mobileStatusBadges = computed(() => {
  const p = property.value;
  if (!p) return [];
  const badges = [];
  if (needsApproval.value) {
    badges.push({ label: 'Needs Approval', tone: 'pf-status-badge--soft' });
  } else if (p.status) {
    badges.push({ label: p.status, tone: 'pf-status-badge--soft' });
  } else if (p.is_active) {
    badges.push({ label: 'Published', tone: 'pf-status-badge--soft' });
  }
  if (p.listing_status === 'sale') {
    badges.push({ label: 'For Sale', tone: 'pf-status-badge--solid' });
  } else if (p.listing_status === 'rent') {
    badges.push({ label: 'For Rent', tone: 'pf-status-badge--solid' });
  }
  return badges;
});

const mobileCommentComposeOpen = ref(false);

/** Desktop Figma gallery badges: Sale/Rent + listing status (e.g. Published). */
const desktopGalleryBadges = computed(() => {
  const p = property.value;
  if (!p) return [];
  const badges = [];
  const listing = String(p.listing_status || '').trim().toLowerCase();
  if (listing === 'sale') badges.push('Sale');
  else if (listing === 'rent') badges.push('Rent');
  else if (p.listing_status) badges.push(p.listing_status);
  if (needsApproval.value) badges.push('Needs Approval');
  else if (p.status) badges.push(p.status);
  return badges;
});

const mobilePurposeLabel = computed(() => {
  const status = property.value?.listing_status;
  if (status === 'sale') return 'For Sale';
  if (status === 'rent') return 'For Rent';
  return status || '';
});

const mobileListingTitle = computed(() => {
  const p = property.value;
  if (!p) return '';
  return p.project?.title || p.area?.name || p.title || p.reference_number || '';
});

// UAE residential rent is quoted as an annual figure. Show that as a period
// label, and the monthly amount agents use when talking to a tenant.
const rentPriceMeta = computed(() => {
  const status = String(property.value?.listing_status || '').trim().toLowerCase();
  if (status !== 'rent') return null;
  const annual = Number(property.value?.price);
  if (!Number.isFinite(annual) || annual <= 0) return null;
  const monthly = Math.round(annual / 12);
  return {
    period: 'Yearly',
    monthly: `AED ${new Intl.NumberFormat('en-US').format(monthly)} a month`,
  };
});

// Same location text as desktop (and the listing card).
const mobileLocationLabel = computed(() => desktopLocationLabel.value);

const desktopListingTitle = computed(() => {
  const p = property.value;
  if (!p) return '';
  // Same as the listing card: project name as the title, area path below it.
  return p.project?.title || p.area?.name || p.title || p.reference_number || '';
});

// Like the listing card (leaf first), but the full path up to the city and country,
// e.g. "Park View, Marina District, Saadiyat Island, Abu Dhabi, UAE".
const desktopLocationLabel = computed(() => {
  const p = property.value;
  if (!p) return '';
  const hierarchy = Array.isArray(p.area?.hierarchy) ? p.area.hierarchy : [];
  const names = hierarchy.map((h) => String(h?.name || '').trim()).filter(Boolean).reverse();
  return names.join(', ') || p.area?.title || p.area?.name || '';
});

const desktopSpecTiles = computed(() => {
  const p = property.value;
  if (!p) return [];
  const tiles = [];
  const push = (label, value) => {
    if (value === null || value === undefined || value === '') return;
    tiles.push({ label, value: String(value) });
  };

  push('Project', p.project?.title);
  push('Property Type', p.property_type?.name);
  if (!hidesBedsBaths(p.property_type) && p.number_of_bedrooms !== null && p.number_of_bedrooms !== undefined) {
    push('Bedrooms', p.number_of_bedrooms === 0 || p.number_of_bedrooms === '0' ? 'Studio' : p.number_of_bedrooms);
  }
  if (!hidesBedsBaths(p.property_type) && p.number_of_bathrooms) {
    push('Bathrooms', p.number_of_bathrooms);
  }
  if (isBuildingProperty.value && floorsLabel.value) {
    push('Floors', p.number_of_floors);
  }
  if (p.size_sqft) push('Area', `${p.size_sqft} Sq ft`);
  else if (p.size_sqmt) push('Area', `${p.size_sqmt} Sq m`);
  if (plotSizeLabel.value) push('Plot Area', plotSizeLabel.value);
  push('Completion Status', p.completion_status);
  push('Developer', p.project?.developer_name || p.developer?.name);
  push('Reference Number', p.reference_number);
  if (p.is_hot_deal === 'Yes') push('Hot Deal', 'Yes');
  // if (p.rented_status && p.rented_until) push('Rented', `until ${p.rented_until}`);
  return tiles;
});

const mobileSpecs = computed(() => {
  const p = property.value;
  if (!p) return [];
  const typeName = (p.property_type?.name || '').toLowerCase();
  const isLand = hidesBedsBaths(typeName); // plot / land / office
  const specs = [];
  if (p.property_type?.name) {
    specs.push({ key: 'type', icon: 'ri-building-4-line', value: p.property_type.name });
  }
  if (!isLand && p.number_of_bedrooms !== null && p.number_of_bedrooms !== undefined) {
    specs.push({
      key: 'beds',
      icon: 'ri-hotel-bed-line',
      value: p.number_of_bedrooms === 0 || p.number_of_bedrooms === '0' ? 'Studio' : String(p.number_of_bedrooms),
    });
  }
  if (p.size_sqft) {
    specs.push({ key: 'size', icon: 'ri-building-line', value: `${p.size_sqft} Sqft` });
  } else if (p.size_sqmt) {
    specs.push({ key: 'size', icon: 'ri-building-line', value: `${p.size_sqmt} Sqm` });
  }
  if (!isLand && p.number_of_bathrooms) {
    specs.push({ key: 'baths', icon: 'ri-drop-line', value: 'Bathroom' });
  }
  return specs;
});

const mobileSpecSentence = computed(() => {
  const p = property.value;
  if (!p) return '';
  const typeName = (p.property_type?.name || '').toLowerCase();
  const isLand = hidesBedsBaths(typeName); // plot / land / office
  const bits = [];
  if (p.property_type?.name) bits.push(p.property_type.name);
  if (!isLand && p.number_of_bedrooms !== null && p.number_of_bedrooms !== undefined) {
    bits.push(p.number_of_bedrooms === 0 || p.number_of_bedrooms === '0' ? 'Studio' : `${p.number_of_bedrooms} beds`);
  }
  if (!isLand && p.number_of_bathrooms) bits.push(`${p.number_of_bathrooms} baths`);
  if (isBuildingProperty.value && Number(p.number_of_floors) > 0) bits.push(`${p.number_of_floors} floors`);
  if (p.size_sqft) bits.push(`${p.size_sqft} Sqft`);
  else if (p.size_sqmt) bits.push(`${p.size_sqmt} m²`);
  return bits.join(' · ');
});

const mobileDetailRows = computed(() => {
  const p = property.value;
  if (!p) return [];
  const rows = [];
  const add = (icon, label, value) => {
    if (value === null || value === undefined || value === '') return;
    rows.push({ icon, label, value: String(value) });
  };
  const typeName = (p.property_type?.name || '').toLowerCase();
  const isLand = hidesBedsBaths(typeName); // plot / land / office
  add('ri-community-line', 'Project', p.project?.title);
  add('ri-building-4-line', 'Property Type', p.property_type?.name);
  if (!isLand && p.number_of_bedrooms !== null && p.number_of_bedrooms !== undefined) {
    add('ri-hotel-bed-line', 'Bedrooms', p.number_of_bedrooms === 0 || p.number_of_bedrooms === '0' ? 'Studio' : String(p.number_of_bedrooms));
  }
  if (!isLand && p.number_of_bathrooms) add('ri-drop-line', 'Bathrooms', p.number_of_bathrooms);
  if (isBuildingProperty.value && Number(p.number_of_floors) > 0) add('ri-building-2-line', 'Floors', p.number_of_floors);
  if (p.size_sqft) add('ri-ruler-line', 'Area', `${p.size_sqft} Sq ft`);
  else if (p.size_sqmt) add('ri-ruler-line', 'Area', `${p.size_sqmt} m²`);
  if (plotSizeLabel.value) add('ri-landscape-line', 'Plot Area', plotSizeLabel.value);
  add('ri-checkbox-circle-line', 'Completion Status', p.completion_status);
  add('ri-building-line', 'Developer', p.project?.developer_name || p.developer?.name);
  add('ri-hashtag', 'Reference Number', p.reference_number);
  add('ri-home-smile-line', 'Occupancy', p.occupancy_status);
  if (p.is_hot_deal === 'Yes') add('ri-fire-line', 'Hot Deal', 'Yes');
  return rows;
});

const mobileDetailPreview = computed(() => mobileDetailRows.value);
const projectDeveloperLogo = computed(() => {
  const project = property.value?.project;
  return project?.developerData?.avatar || project?.developer?.avatar || '';
});
const pfSheet = ref(null);
const pfSheetTitle = computed(() => {
  if (pfSheet.value === 'details') return 'Property Details';
  if (pfSheet.value === 'description') return 'Notes';
  if (pfSheet.value === 'amenities') return 'Amenities';
  return '';
});
function openPfSheet(kind) { pfSheet.value = kind; }
function closePfSheet() { pfSheet.value = null; }

watch(
  [isMobileViewport, () => property.value?.agent, onlyShow],
  () => {
    document.body.classList.remove('ps-mobile-agent-bar-open');
  },
  { immediate: true },
);
const canMarkAsConverted = computed(() => {
  return canEditProperty.value;
});

    // Area Hierarchy Computed Properties
    const areaHierarchy = computed(() => {
      if (!property.value?.area) return [];
      
      const hierarchy = [];
      let currentArea = property.value.area;
      
      // Build hierarchy from current area to root
      while (currentArea) {
        hierarchy.unshift(currentArea);
        currentArea = currentArea.parent;
      }
      
      return hierarchy;
    });

    const hasAreaHierarchy = computed(() => {
      return areaHierarchy.value.length > 1;
    });

    const hasAreaChildren = computed(() => {
      return property.value?.area?.children && property.value.area.children.length > 0;
    });

    // Helper functions
    const getApprovedOwnerData = () => {
      if (isPropertyOwner.value) {
        return property.value.owner;
      }
      
      if (requestStatus.value?.owner_info_status === 'approved' && property.value?.owner) {
        return property.value.owner;
      }
      
      return null;
    };

    const getOwnerDataForModal = () => {
      return getApprovedOwnerData();
    };

    const ownerCardFullName = computed(() => {
      const o = getOwnerDataForModal();
      if (!o) return 'Owner';
      return [o.first_name, o.last_name].filter(Boolean).join(' ').trim() || 'Owner';
    });

    const ownerCardInitials = computed(() => {
      const o = getOwnerDataForModal();
      if (!o) return 'O';
      const first = (o.first_name || '').trim().charAt(0);
      const last = (o.last_name || '').trim().charAt(0);
      const initials = `${first}${last}`.toUpperCase();
      return initials || 'O';
    });

    const ownerCardChips = computed(() => {
      const o = getOwnerDataForModal();
      if (!o) return [];
      const chips = [];
      if (o.salutation) chips.push({ label: o.salutation, tone: 'owner-card__chip--soft' });
      if (o.nationality) chips.push({ label: o.nationality, tone: 'owner-card__chip--mint' });
      if (o.residency_status) {
        chips.push({
          label: o.residency_status === 'resident' ? 'Resident' : 'Non-Resident',
          tone: o.residency_status === 'resident' ? 'owner-card__chip--mint' : 'owner-card__chip--warm',
        });
      }
      return chips;
    });

    const ownerHasContact = computed(() => {
      const o = getOwnerDataForModal();
      if (!o) return false;
      return !!(o.phone_number || o.whatsapp_number || o.second_phone_number || o.email);
    });

    const hasPersonalInfo = computed(() => {
      const o = getOwnerDataForModal();
      if (!o) return false;
      return !!(o.location_name || o.location_id);
    });

    const getUnitNumber = () => {
      if (isPropertyOwner.value) {
        return property.value?.unit_number || 'Not Set';
      }
      
      if (requestStatus.value?.unit_number_status === 'approved') {
        return property.value?.unit_number || 'N/A';
      }
      
      return 'N/A';
    };

    // Mobile mirror of the sidebar unit/owner sections (same visibility rules).
    const mobileShowsUnitNumber = computed(() => isPropertyOwner.value
      || (requestStatus.value?.unit_number_status === 'approved' && property.value?.canShowUnitNumber && !onlyShow.value));
    const mobileShowsOwnerInfo = computed(() => isPropertyOwner.value
      || (requestStatus.value?.owner_info_status === 'approved' && property.value?.canShowOwner && !onlyShow.value && !!getApprovedOwnerData()));

    // Area Type Methods
    const getAreaType = (area) => {
      if (!area) return 'Area';
      
      // Use the area type if available
      if (area.type) {
        const typeMap = {
          'country': 'Country',
          'city': 'City', 
          'area': 'Area',
          'community': 'Community',
          'sub_community': 'Sub Community',
          'cluster': 'Cluster',
          'building': 'Building',
          'faces': 'Faces'
        };
        return typeMap[area.type] || area.type;
      }
      
      // Fallback based on hierarchy level
      const level = areaHierarchy.value.findIndex(a => a.id === area.id);
      const types = ['Country', 'City', 'Area', 'Community', 'Sub Community', 'Cluster', 'Building', 'Faces'];
      return types[level] || 'Area';
    };

    const getLevelType = (areaType) => {
      const descriptionMap = {
        'country': 'Top-level country',
        'city': 'City within a country', 
        'area': 'Area within a city',
        'community': 'Community within an area',
        'sub_community': 'Sub-community within a community',
        'cluster': 'Cluster of buildings',
        'building': 'Individual building',
        'faces': 'Building faces/units'
      };
      
      return descriptionMap[areaType] || '';
    };

    // Dropdown Methods
  const toggleActionsDropdown = async () => {
  showActionsDropdown.value = !showActionsDropdown.value;

  if (showActionsDropdown.value) {
    document.body.classList.add('property-actions-open');
  } else {
    document.body.classList.remove('property-actions-open');
  }

  await nextTick();
  schedulePropertySidebarSync();
  setTimeout(schedulePropertySidebarSync, 50);
  setTimeout(schedulePropertySidebarSync, 200);
};

const closeActionsDropdown = async () => {
  showActionsDropdown.value = false;
  document.body.classList.remove('property-actions-open');

  await nextTick();
  schedulePropertySidebarSync();
  setTimeout(schedulePropertySidebarSync, 50);
};

const mobilePropertyActionsOpen = ref(false);

const openMobilePropertyActions = () => {
  if (!property.value || onlyShow.value) return;
  mobilePropertyActionsOpen.value = true;
  document.body.classList.add('mobile-listing-sheet-open');
};

const closeMobilePropertyActions = () => {
  mobilePropertyActionsOpen.value = false;
  document.body.classList.remove('mobile-listing-sheet-open');
};

watch(isMobileViewport, (mobile) => {
  if (!mobile) closeMobilePropertyActions();
});

const runPropertyMenuAction = (action) => {
  closeMobilePropertyActions();
  closeActionsDropdown();
  if (typeof action === 'function') {
    action();
  }
};

    const toggleArchive = async () => {
      const result = await Swal.fire({
        title: property.value.is_archived ? 'Unarchive Property?' : 'Archive Property?',
        text: property.value.is_archived 
          ? 'This property will become visible in listings.' 
          : 'This property will be hidden from listings.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: 'var(--color-primary)',
        cancelButtonColor: '#6c757d',
        confirmButtonText: property.value.is_archived ? 'Yes, Unarchive' : 'Yes, Archive',
        cancelButtonText: 'Cancel'
      });

      if (!result.isConfirmed) return;

      try {
        const response = await api.patch(`/listings/properties/${property.value.id}/toggle-archive`);
        
        if (response.data.status) {
          property.value.is_archived = !property.value.is_archived;
          proxy.$showNotification(
            `Property ${property.value.is_archived ? 'archived' : 'unarchived'} successfully!`,
            'success'
          );
          closeActionsDropdown();
        }
      } catch (error) {
        handleApiError(error, 'Failed to update archive status');
      }
    };

    const toggleActive = async () => {
      const result = await Swal.fire({
        title: property.value.is_active ? 'Deactivate Property?' : 'Activate Property?',
        text: property.value.is_active 
          ? 'This property will be marked as inactive.' 
          : 'This property will be marked as active.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: 'var(--color-primary)',
        cancelButtonColor: '#6c757d',
        confirmButtonText: property.value.is_active ? 'Yes, Deactivate' : 'Yes, Activate',
        cancelButtonText: 'Cancel'
      });

      if (!result.isConfirmed) return;

      try {
        const response = await api.patch(`/listings/properties/${property.value.id}/toggle-status`);
        
        if (response.data.status) {
          property.value.is_active = !property.value.is_active;
          proxy.$showNotification(
            `Property ${property.value.is_active ? 'activated' : 'deactivated'} successfully!`,
            'success'
          );
          closeActionsDropdown();
        }
      } catch (error) {
        handleApiError(error, 'Failed to update active status');
      }
    };

    const openAssignAgentModal = async () => {
      try {
        const response = await api.get('/listings/agents');
        if (response.data.status) {
          availableAgents.value = response.data.data;
          showAssignAgentModal.value = true;
          closeActionsDropdown();
        }
      } catch (error) {
        handleApiError(error, 'Failed to load agents');
      }
    };

    const assignToAgent = async () => {
      try {
        assigningAgent.value = true;
        
        const response = await api.patch(`/listings/properties/${property.value.id}/assign-agent`, {
          agent_id: selectedAgentId.value,
          notes: assignmentNotes.value
        });
        
        if (response.data.status) {
          proxy.$showNotification('Property assigned to agent successfully!', 'success');
          property.value.agent = response.data.data.agent;
          showAssignAgentModal.value = false;
          selectedAgentId.value = '';
          assignmentNotes.value = '';
        }
      } catch (error) {
        handleApiError(error, 'Failed to assign agent');
      } finally {
        assigningAgent.value = false;
      }
    };
const showSoldOutModal = ref(false);

const soldByChoice = ref(null);
const showAddOwnerModal = ref(false);


const showOIAgentSelection = ref(false);
const showAToAModal = ref(false);
const aToAData = ref({
  company_name:'',
  agent_name: '',
  agent_phone: '',
  commercial_license: ''
});
const submittingATO = ref(false);
const aToAType = ref('sold'); // 'sold' or 'rented'

const showOIAgentSelectionRent = ref(false);

const isSubmittingOwner = ref(false);
const ownerNationalities = ref([...nationalityNames]);
const ownerLocations = ref([]);
const newOwner = ref({
  salutation: '',
  first_name: '',
  last_name: '',
  email: '',
  phone_number: '',
  whatsapp_number: '',
  second_phone_number: '',
  nationality: '',
  residency_status: '',
  location_id: '',
  id_front: null,
  id_back: null,
  visa_copy: null,
  passport_copy: null,
  notes: '',
  additionalDocuments: []
});

// Seller of the sale — last step of "Sold by OIA → OIA Agent" (after the agent is picked).
// Sent only with OIA-agent sales (me / another_agent); the backend requires it, saves it on
// the listing and links it to the deal created for this unit.
const showSoldSellerStep = ref(false);
const pendingSoldAgentId = ref(null);
const soldSellerSubmitting = ref(false);
const pendingSoldAgentIsMe = computed(() =>
  !!pendingSoldAgentId.value && pendingSoldAgentId.value === getCurrentUser()?.id
);
const emptySoldSeller = () => ({
  first_name: '',
  last_name: '',
  phone: '',
  email: '',
  nationality: null,
  residency_status: '',
  date_of_birth: '',
});
const soldSeller = ref(emptySoldSeller());
const soldSellerDocTypes = [
  { value: 'national_id', label: 'National ID' },
  { value: 'passport', label: 'Passport' },
  { value: 'visa', label: 'Visa' },
  { value: 'title_deed', label: 'Title Deed' },
];
const soldSellerFiles = ref({ national_id: [], passport: [], visa: [], title_deed: [] });

// Required seller data (same rules as the backend): name, phone, nationality, residency;
// Passport always, National ID for residents.
const soldSellerShowErrors = ref(false);
const isSoldSellerDocRequired = (type) =>
  type === 'passport' || (type === 'national_id' && soldSeller.value?.residency_status === 'resident');

const soldSellerErrors = computed(() => {
  const s = soldSeller.value || {};
  const blank = (v) => v === null || v === undefined || String(v).trim() === '';
  const errors = {};
  if (blank(s.first_name)) errors.first_name = 'First name is required';
  if (blank(s.last_name)) errors.last_name = 'Last name is required';
  if (blank(s.phone)) errors.phone = 'Phone is required';
  if (!blank(s.email) && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(s.email).trim())) {
    errors.email = 'Enter a valid email';
  }
  if (blank(s.nationality)) errors.nationality = 'Nationality is required';
  if (blank(s.residency_status)) errors.residency_status = 'Residency status is required';
  soldSellerDocTypes.forEach(({ value, label }) => {
    if (isSoldSellerDocRequired(value) && !(soldSellerFiles.value?.[value] || []).length) {
      errors['doc_' + value] = `${label} is required`;
    }
  });
  return errors;
});

const continueSoldSeller = async () => {
  soldSellerShowErrors.value = true;
  if (Object.keys(soldSellerErrors.value).length) {
    proxy.$showNotification('Please complete the required seller details and documents', 'warning');
    return;
  }

  if (pendingSoldAgentIsMe.value) {
    // Sold by me → next: add the new owner (that flow submits mark-converted with this seller).
    showSoldSellerStep.value = false;
    soldByChoice.value = 'me';
    return;
  }

  soldSellerSubmitting.value = true;
  try {
    await markAsSoldByAnotherAgent(pendingSoldAgentId.value);
  } finally {
    soldSellerSubmitting.value = false;
  }
};

// Back from the seller step → agent selection.
const backFromSoldSeller = () => {
  showSoldSellerStep.value = false;
  soldByChoice.value = 'oia';
  showOIAgentSelection.value = true;
};

const soldSellerRequiredDocTypes = computed(() =>
  soldSellerDocTypes.map((d) => d.value).filter(isSoldSellerDocRequired)
);

const setSoldSellerFiles = (type, files) => {
  soldSellerFiles.value = { ...soldSellerFiles.value, [type]: files || [] };
};

// ---- Rental: landlord step (same form + rules, reusing the seller state) ----
// Last step of "Rented by OIA → OIA Agent"; the backend requires it for me / another_agent.
const showLandlordStep = ref(false);

const continueLandlord = async () => {
  soldSellerShowErrors.value = true;
  if (Object.keys(soldSellerErrors.value).length) {
    proxy.$showNotification('Please complete the required landlord details and documents', 'warning');
    return;
  }

  if (pendingSoldAgentIsMe.value) {
    // Rented by me → next: add the new tenant (that flow submits mark-rented with this landlord).
    showLandlordStep.value = false;
    rentedByChoice.value = 'me';
    return;
  }

  soldSellerSubmitting.value = true;
  try {
    await markAsRentedByAnotherAgent(pendingSoldAgentId.value);
  } finally {
    soldSellerSubmitting.value = false;
  }
};

// Back from the landlord step → agent selection.
const backFromLandlord = () => {
  showLandlordStep.value = false;
  rentedByChoice.value = 'oia';
  showOIAgentSelectionRent.value = true;
};

const resetSoldSeller = () => {
  // Prefill from the current owner — on the "new owner" path the owner is swapped to the
  // buyer later (/soldBy), so this must happen when the modal opens.
  const owner = property.value?.owner || null;
  soldSeller.value = {
    ...emptySoldSeller(),
    ...(owner ? {
      first_name: owner.first_name || '',
      last_name: owner.last_name || '',
      phone: owner.phone_number || '',
      email: owner.email || '',
      nationality: owner.nationality || null,
      residency_status: owner.residency_status || '',
    } : {}),
  };
  soldSellerFiles.value = { national_id: [], passport: [], visa: [], title_deed: [] };
  showSoldSellerStep.value = false;
  showLandlordStep.value = false;
  pendingSoldAgentId.value = null;
  soldSellerShowErrors.value = false;
};

const appendFormValue = (fd, key, value) => {
  if (value === null || value === undefined) return;
  if (value instanceof File) {
    fd.append(key, value);
  } else if (Array.isArray(value)) {
    value.forEach((v, i) => appendFormValue(fd, `${key}[${i}]`, v));
  } else if (typeof value === 'object') {
    Object.entries(value).forEach(([k, v]) => appendFormValue(fd, `${key}[${k}]`, v));
  } else {
    fd.append(key, value);
  }
};

// Close a listing (mark-converted / mark-rented): payload + the seller / landlord details
// and documents when an OIA agent did it, as multipart (POST + _method=PATCH for the files).
const submitListingClose = (endpoint, payload, by, partyPrefix) => {
  const fd = new FormData();
  Object.entries(payload || {}).forEach(([k, v]) => appendFormValue(fd, k, v));

  // Party only for OIA-agent deals (the deal created on this unit gets it).
  if (['me', 'another_agent'].includes(by)) {
    const party = soldSeller.value || {};
    Object.entries(party).forEach(([k, v]) => {
      if (v !== null && v !== undefined && v !== '') fd.append(`${partyPrefix}_details[${k}]`, v);
    });

    let i = 0;
    Object.entries(soldSellerFiles.value || {}).forEach(([type, files]) => {
      (files || []).forEach((file) => {
        fd.append(`${partyPrefix}_documents[${i}][document_type]`, type);
        fd.append(`${partyPrefix}_documents[${i}][file]`, file);
        i++;
      });
    });
  }

  fd.append('_method', 'PATCH');

  return api.post(`/listings/properties/${property.value.id}/${endpoint}`, fd, {
    headers: { 'Content-Type': 'multipart/form-data' },
  });
};

// Every "mark as sold" call (seller) / "mark as rented" call (landlord).
const submitMarkConverted = (payload) =>
  submitListingClose('mark-converted', payload, payload?.sold_by, 'seller');
const submitMarkRented = (payload) =>
  submitListingClose('mark-rented', payload, payload?.rented_by, 'landlord');

const openSoldOutModal = () => {
  showSoldOutModal.value = true;
  soldByChoice.value = null;
  selectedSoldByAgent.value = null;
  resetSoldSeller();
  closeActionsDropdown();
};


// أضف هذه المتغيرات في setup() مع بقية المتغيرات
const showOtherCompanyModal = ref(false);
const otherCompanyData = ref({
  agent_name: '',
  agent_phone: '',
  agent_email: '',
  company_name: ''
});
const submittingOtherCompany = ref(false);
const otherCompanyType = ref('sold'); // 'sold' or 'rented'

// إضافة دالة لفتح مودال الشركة الأخرى
const openOtherCompanyModal = (type) => {
  submittedOtherCompany.value = false;

  otherCompanyType.value = type; // 'sold' or 'rented'
  otherCompanyData.value = {
    agent_name: '',
    agent_phone: '',
    agent_email: '',
    company_name: ''
  };
  showOtherCompanyModal.value = true;
  
  if (type === 'sold') {
    showSoldOutModal.value = false;
  } else {
    showRentedModal.value = false;
  }
};
const backToRentedOptions = () => {
    rentedByChoice.value = null;
};

const markAsRentedByOwnerConfirm = async () => {
    if (!rentedDate.value) {
        proxy.$showNotification('Please select rented date', 'warning');
        return;
    }
    await markAsRentedByOwner();
};
// دالة لإغلاق مودال الشركة الأخرى
const closeOtherCompanyModal = () => {
  showOtherCompanyModal.value = false;
  otherCompanyData.value = {
    agent_name: '',
    agent_phone: '',
    agent_email: '',
    company_name: ''
  };
  otherCompanyType.value = 'sold';
};


const submitOtherCompany = async () => {
  submittedOtherCompany.value = true;

  // التحقق من صحة البيانات
  if (!otherCompanyData.value.company_name.trim()) {
    proxy.$showNotification('Please enter company name', 'warning');
    submittedOtherCompany.value = false;
    return;
  }
  
  if (!otherCompanyData.value.agent_name.trim()) {
    proxy.$showNotification('Please enter agent name', 'warning');
    submittedOtherCompany.value = false;
    return;
  }
  
  if (!otherCompanyData.value.agent_phone.trim()) {
    proxy.$showNotification('Please enter agent phone number', 'warning');
    submittedOtherCompany.value = false;
    return;
  }
  
  // التحقق من تاريخ الإيجار إذا كان النوع rented
  if (otherCompanyType.value === 'rented' && !rentedDate.value) {
    proxy.$showNotification('Please select rented date', 'warning');
    submittedOtherCompany.value = false;
    return;
  }
  
  try {
    submittingOtherCompany.value = true;
    
    if (otherCompanyType.value === 'sold') {
      await markAsSoldWithOtherCompany();
    } else {
      await markAsRentedWithOtherCompany();
    }
  } catch (error) {
    console.error('Submit error:', error);
    proxy.$showNotification(error.response?.data?.message || 'Failed to submit other company data', 'error');
    submittedOtherCompany.value = false;
  } finally {
    submittingOtherCompany.value = false;
  }
};

const markAsSoldWithOtherCompany = async () => {
  try {
    const payload = {
      sold_by: 'other_company',
      other_company_details: {
        company_name: otherCompanyData.value.company_name,
        agent_name: otherCompanyData.value.agent_name,
        agent_phone: otherCompanyData.value.agent_phone,
        agent_email: otherCompanyData.value.agent_email || null
      }
    };
    
    const response = await submitMarkConverted(payload);
    
    if (response.data.status) {
      // تحديث البيانات المحلية
      property.value.status = 'converted';
      property.value.sold_by = 'other_company';
      property.value.sold_by_company_name = otherCompanyData.value.company_name;
      property.value.sold_by_agent_name = otherCompanyData.value.agent_name;
      property.value.sold_by_agent_phone = otherCompanyData.value.agent_phone;
      property.value.sold_by_agent_email = otherCompanyData.value.agent_email || null;
      
      proxy.$showNotification(`Property marked as sold by ${otherCompanyData.value.company_name}!`, 'success');
      
      // إغلاق المودالات
      closeOtherCompanyModal();
      closeSoldOutModal();
      
      // تحديث الصفحة أو إعادة تحميل البيانات
      await fetchProperty();
    } else {
      throw new Error(response.data.message || 'Failed to mark as sold');
    }
  } catch (error) {
    console.error('Mark as sold error:', error);
    throw error;
  }
};

const markAsRentedWithOtherCompany = async () => {
  if (!rentedDate.value) {
    proxy.$showNotification('Please select rented date', 'warning');
    return;
  }
  
  try {
    const payload = {
      rented_by: 'other_company',
      rented_date: rentedDate.value,
      other_company_details: {
        company_name: otherCompanyData.value.company_name,
        agent_name: otherCompanyData.value.agent_name,
        agent_phone: otherCompanyData.value.agent_phone,
        agent_email: otherCompanyData.value.agent_email || null
      }
    };
    
    const response = await submitMarkRented(payload);
    
    if (response.data.status) {
      // تحديث البيانات المحلية
      property.value.status = 'rented';
      property.value.rented_by = 'other_company';
      property.value.rented_by_company_name = otherCompanyData.value.company_name;
      property.value.rented_by_agent_name = otherCompanyData.value.agent_name;
      property.value.rented_by_agent_phone = otherCompanyData.value.agent_phone;
      property.value.rented_by_agent_email = otherCompanyData.value.agent_email || null;
      property.value.rented_date = rentedDate.value;
      
      proxy.$showNotification(`Property marked as rented by ${otherCompanyData.value.company_name}!`, 'success');
      
      // إغلاق المودالات
      closeOtherCompanyModal();
      closeRentedModal();
      
      // تحديث الصفحة أو إعادة تحميل البيانات
      await fetchProperty();
    } else {
      throw new Error(response.data.message || 'Failed to mark as rented');
    }
  } catch (error) {
    console.error('Mark as rented error:', error);
    throw error;
  }
};



const selectSoldBy = async (soldBy) => {
    if (soldBy === 'owner') {
      closeSoldOutModal();
        // Sold by Owner - يظهر alert confirm فقط
        const result = await Swal.fire({
            title: 'Confirm Sold by Owner',
            text: 'Are you sure you want to mark this property as sold directly by the owner? This action cannot be undone.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Confirm',
            cancelButtonText: 'Cancel'
        });

        if (result.isConfirmed) {
            await markAsSoldByOwner();
        }
        return;
    }
    
    if (soldBy === 'oia') {
        // Sold by OIA - يفتح المستوى الثاني
        soldByChoice.value = 'oia';
        return;
    }
};

const markAsSoldByOwner = async () => {
    try {
        const payload = { sold_by: 'owner' };
        const response = await submitMarkConverted(payload);
        
        if (response.data.status) {
            property.value.status = 'converted';
            property.value.sold_by = 'owner';
            proxy.$showNotification('Property marked as sold by owner!', 'success');
            closeSoldOutModal();
        }
    } catch (error) {
        handleApiError(error, 'Failed to mark as sold by owner');
    }
};

// ✅ فتح مودال اختيار الـ OIA Agent
const openOIAgentSelection = async () => {
    console.log('🔍 Opening OIA Agent selection...');
    await fetchAvailableAgentsForSoldBy();
    showOIAgentSelection.value = true;
    console.log('✅ showOIAgentSelection =', showOIAgentSelection.value);
};

// ✅ جلب الأجنت من الـ API
const fetchAvailableAgentsForSoldBy = async () => {
    try {
        loadingAgentsForSoldBy.value = true;
        console.log('📡 Fetching agents from /listings/agents');
        const response = await api.get('/listings/agents');
        console.log('📦 Response:', response.data);
        
        if (response.data.status) {
            availableAgentsForSoldBy.value = response.data.data;
            console.log('✅ Agents loaded:', availableAgentsForSoldBy.value.length);
        } else {
            console.log('❌ No agents or status false');
            availableAgentsForSoldBy.value = [];
        }
    } catch (error) {
        console.error('❌ Error fetching agents:', error);
        handleApiError(error, 'Failed to load agents');
        availableAgentsForSoldBy.value = [];
    } finally {
        loadingAgentsForSoldBy.value = false;
    }
};

const backToOIAOptions = () => {
    showOIAgentSelection.value = false;
    soldByChoice.value = 'oia';
};

const markAsSoldByOIAgent = async () => {
    if (!selectedSoldByAgent.value) {
        proxy.$showNotification('Please select an agent', 'warning');
        return;
    }
    
    // Last step: seller details + documents (required). continueSoldSeller() then goes on to
    // "Sold by Me" (add new owner) or submits "Sold by Another Agent".
    pendingSoldAgentId.value = selectedSoldByAgent.value;
    showOIAgentSelection.value = false;
    soldSellerShowErrors.value = false;
    showSoldSellerStep.value = true;
};

// بيع عن طريق Agent آخر
const markAsSoldByAnotherAgent = async (agentId) => {
    try {
        const payload = { 
            sold_by: 'another_agent',
            agent_id: agentId
        };
        
        const response = await submitMarkConverted(payload);
        
        if (response.data.status) {
            property.value.status = 'converted';
            property.value.sold_by = 'another_agent';
            property.value.sold_by_agent_id = agentId;
            const selectedAgent = availableAgentsForSoldBy.value.find(a => a.id === agentId);
            property.value.sold_by_agent_name = selectedAgent?.name;
            proxy.$showNotification('Property marked as sold by another agent!', 'success');
            closeSoldOutModal();
        }
    } catch (error) {
        handleApiError(error, 'Failed to mark as sold by another agent');
    }
};

// فتح مودال A to A
const openAToAModalForSale = () => {
    aToAType.value = 'sold';
    aToAData.value = { company_name:'',agent_name: '', agent_phone: '', commercial_license: '' };
    showAToAModal.value = true;
    closeSoldOutModal();
};

// تأكيد A to A
const submitAToA = async () => {
    if (!aToAData.value.company_name.trim() || !aToAData.value.agent_name.trim() || !aToAData.value.agent_phone.trim() || !aToAData.value.commercial_license.trim()) {
        proxy.$showNotification('Please fill all required fields', 'warning');
        return;
    }

    try {
        submittingATO.value = true;
        
        const payload = {
            sold_by: 'a_to_a',
            a_to_a_details: {
              company_name:aToAData.value.company_name,
                agent_name: aToAData.value.agent_name,
                agent_phone: aToAData.value.agent_phone,
                commercial_license: aToAData.value.commercial_license
            }
        };
        
        const response = await submitMarkConverted(payload);
        
        if (response.data.status) {
            property.value.status = 'converted';
            property.value.sold_by = 'a_to_a';
            proxy.$showNotification('Property marked as sold via A to A!', 'success');
            closeAToAModal();
            closeSoldOutModal();
            await fetchProperty();
        }
    } catch (error) {
        handleApiError(error, 'Failed to submit A to A transaction');
    } finally {
        submittingATO.value = false;
    }
};

const closeAToAModal = () => {
    showAToAModal.value = false;
    aToAData.value = { company_name:'',agent_name: '', agent_phone: '', commercial_license: '' };
};

const closeSoldOutModal = () => {
    showSoldOutModal.value = false;
    soldByChoice.value = null;
    selectedSoldByAgent.value = null;
    showOIAgentSelection.value = false;
};
// في setup()
const showRentedModal = ref(false);
const rentedByChoice = ref(null);
const selectedRentedByAgent = ref(null);
const rentedDate = ref('');
const availableAgentsForRentedBy = ref([]);
const loadingAgentsForRentedBy = ref(false);
const addPersonType = ref('owner');

// دالة فتح مودال الإيجار
const openRentedModal = () => {
    showRentedModal.value = true;
    rentedByChoice.value = null;
    selectedRentedByAgent.value = null;
    rentedDate.value = new Date().toISOString().split('T')[0];
    resetSoldSeller(); // landlord form, prefilled from the owner
    closeActionsDropdown();
};

// دالة جلب الأجنت للإيجار
const fetchAvailableAgentsForRentedBy = async () => {
    try {
        loadingAgentsForRentedBy.value = true;
        const response = await api.get('/listings/agents');
        if (response.data.status) {
            availableAgentsForRentedBy.value = response.data.data;
        }
    } catch (error) {
        handleApiError(error, 'Failed to load agents');
    } finally {
        loadingAgentsForRentedBy.value = false;
    }
};

// دالة اختيار نوع الإيجار (المستوى الأول)
const selectRentedBy = async (rentedBy) => {
    if (rentedBy === 'owner') {
      closeRentedModal();
        const result = await Swal.fire({
            title: 'Confirm Rented by Owner',
            text: 'Are you sure you want to mark this property as rented directly by the owner?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Confirm',
            cancelButtonText: 'Cancel'
        });

        if (result.isConfirmed) {
            await markAsRentedByOwner();
        }
        return;
    }
    
    if (rentedBy === 'oia') {
        rentedByChoice.value = 'oia';
        return;
    }
};

const markAsRentedByOwner = async () => {
    // if (!rentedDate.value) {
    //     proxy.$showNotification('Please select rented date', 'warning');
    //     return;
    // }
    
    try {
        const payload = { rented_by: 'owner', rented_date: rentedDate.value };
        const response = await submitMarkRented(payload);
        
        if (response.data.status) {
            property.value.status = 'rented';
            property.value.rented_by = 'owner';
            property.value.rented_date = rentedDate.value;
            proxy.$showNotification('Property marked as rented by owner!', 'success');
            closeRentedModal();
        }
    } catch (error) {
        handleApiError(error, 'Failed to mark as rented by owner');
    }
};

const openOIAgentSelectionRent = async () => {
    await fetchAvailableAgentsForRentedBy();
    showOIAgentSelectionRent.value = true;
};



const backToOIAOptionsRent = () => {
    showOIAgentSelectionRent.value = false;
    rentedByChoice.value = 'oia';
        selectedRentedByAgent.value = null;

};

const markAsRentedByOIAgent = async () => {
    if (!selectedRentedByAgent.value) {
        proxy.$showNotification('Please select an agent', 'warning');
        return;
    }
    
    if (!rentedDate.value) {
        proxy.$showNotification('Please select rented date', 'warning');
        return;
    }
    
    // Last step: landlord details + documents (required). continueLandlord() then goes on to
    // "Rented by Me" (add new tenant) or submits "Rented by Another Agent".
    pendingSoldAgentId.value = selectedRentedByAgent.value;
    showOIAgentSelectionRent.value = false;
    soldSellerShowErrors.value = false;
    showLandlordStep.value = true;
};

const markAsRentedByAnotherAgent = async (agentId) => {
    try {
        const payload = { 
            rented_by: 'another_agent',
            agent_id: agentId,
            rented_date: rentedDate.value
        };
        
        const response = await submitMarkRented(payload);
        
        if (response.data.status) {
            property.value.status = 'rented';
            property.value.rented_by = 'another_agent';
            property.value.rented_by_agent_id = agentId;
            property.value.rented_date = rentedDate.value;
            const selectedAgent = availableAgentsForRentedBy.value.find(a => a.id === agentId);
            property.value.rented_by_agent_name = selectedAgent?.name;
            proxy.$showNotification('Property marked as rented by another agent!', 'success');
            closeRentedModal();
        }
    } catch (error) {
        handleApiError(error, 'Failed to mark as rented by another agent');
    }
};

const openAToAModalForRent = () => {
    aToAType.value = 'rented';
    aToAData.value = {company_name:'',agent_name: '', agent_phone: '', commercial_license: '' };
    showAToAModal.value = true;
    closeRentedModal();
};

const submitAToAForRent = async () => {
    if (!aToAData.value.company_name.trim() || !aToAData.value.agent_name.trim() || !aToAData.value.agent_phone.trim() || !aToAData.value.commercial_license.trim()) {
        proxy.$showNotification('Please fill all required fields', 'warning');
        return;
    }
    
    if (!rentedDate.value) {
        proxy.$showNotification('Please select rented date', 'warning');
        return;
    }

    try {
        submittingATO.value = true;
        
        const payload = {
            rented_by: 'a_to_a',
            rented_date: rentedDate.value,
            a_to_a_details: {
              company_name:aToAData.value.company_name,
                agent_name: aToAData.value.agent_name,
                agent_phone: aToAData.value.agent_phone,
                commercial_license: aToAData.value.commercial_license
            }
        };
        
        const response = await submitMarkRented(payload);
        
        if (response.data.status) {
            property.value.status = 'rented';
            property.value.rented_by = 'a_to_a';
            property.value.rented_date = rentedDate.value;
            proxy.$showNotification('Property marked as rented via A to A!', 'success');
            closeAToAModal();
            closeRentedModal();
            await fetchProperty();
        }
    } catch (error) {
        handleApiError(error, 'Failed to submit A to A transaction');
    } finally {
        submittingATO.value = false;
    }
};

const closeRentedModal = () => {
    showRentedModal.value = false;
    rentedByChoice.value = null;
    selectedRentedByAgent.value = null;
    showOIAgentSelectionRent.value = false;
    rentedDate.value = '';
};
// دالة تنفيذ الإيجار
const markAsRented = async (rentedBy, agentId = null, ownerId = null) => {
    const rentedByText = rentedBy === 'oia' ? 'Oia' : 
                        rentedBy === 'other_company' ? 'Other Company' :
                        rentedBy === 'another_agent' ? 'Another Agent' : 
                        'you';
      showRentedModal.value = false;
    if (rentedBy === 'another_agent' && !agentId) {
        proxy.$showNotification('Please select an agent', 'warning');
        return;
    }

    const result = await Swal.fire({
        title: `Mark as Rented by ${rentedByText}?`,
        text: rentedBy === 'another_agent' 
            ? `This property will be marked as rented by the selected agent.`
            : `This property will be marked as rented by ${rentedByText}.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: `Yes, Mark as Rented`,
        cancelButtonText: 'Cancel'
    });

    if (!result.isConfirmed) return;

    try {
        const payload = { 
            rented_by: rentedBy,
            rented_date: rentedDate.value
        };
        
        if (rentedBy === 'another_agent' && agentId) {
            payload.agent_id = agentId;
        }
        
        if (ownerId) {
            payload.owner_id = ownerId;
        }
        
        const response = await submitMarkRented(payload);
        
        if (response.data.status) {
            property.value.status = 'rented';
            property.value.rented_by = rentedBy;
            property.value.rented_date = rentedDate.value;
            if (rentedBy === 'another_agent') {
                property.value.rented_by_agent_id = agentId;
                const selectedAgent = availableAgentsForRentedBy.value.find(a => a.id === agentId);
                property.value.rented_by_agent_name = selectedAgent?.name;
            }
            proxy.$showNotification(`Property marked as rented by ${rentedByText}!`, 'success');
            showRentedModal.value = false;
            selectedRentedByAgent.value = null;
            rentedDate.value = '';
        }
    } catch (error) {
        handleApiError(error, 'Failed to mark as rented');
    }
};

const submitNewOwnerAndMarkSold = async () => {
    if (!newOwner.value.first_name?.trim() || !newOwner.value.last_name?.trim() || 
        !newOwner.value.phone_number?.trim() || !newOwner.value.salutation) {
        proxy.$showNotification('Please fill required fields: Salutation, First name, Last name, Phone', 'warning');
        return;
    }
    
    // تحديد نوع العملية (بيع أم إيجار)
    const isRent = addPersonType.value === 'tenant';
    const typeChoice = isRent ? rentedByChoice.value : soldByChoice.value;
    const selectedAgent = isRent ? selectedRentedByAgent.value : selectedSoldByAgent.value;
    
    if (!typeChoice || !property.value?.id) return;

    try {
        isSubmittingOwner.value = true;
        const formData = new FormData();
        
        // إضافة جميع الحقول (نفس الكود)
        if (newOwner.value.salutation) formData.append('salutation', newOwner.value.salutation);
        formData.append('first_name', newOwner.value.first_name.trim());
        formData.append('last_name', newOwner.value.last_name.trim());
        if (newOwner.value.email?.trim()) formData.append('email', newOwner.value.email.trim());
        formData.append('phone_number', newOwner.value.phone_number.trim());
        if (newOwner.value.whatsapp_number?.trim()) formData.append('whatsapp_number', newOwner.value.whatsapp_number.trim());
        if (newOwner.value.second_phone_number?.trim()) formData.append('second_phone_number', newOwner.value.second_phone_number.trim());
        if (newOwner.value.nationality) formData.append('nationality', newOwner.value.nationality);
        if (newOwner.value.residency_status) formData.append('residency_status', newOwner.value.residency_status);
        if (newOwner.value.location_id) formData.append('location_id', newOwner.value.location_id);
        if (newOwner.value.notes?.trim()) formData.append('notes', newOwner.value.notes.trim());
        
        // رفع الملفات
        if (newOwner.value.id_front instanceof File) formData.append('id_front', newOwner.value.id_front);
        if (newOwner.value.id_back instanceof File) formData.append('id_back', newOwner.value.id_back);
        if (newOwner.value.visa_copy instanceof File) formData.append('visa_copy', newOwner.value.visa_copy);
        if (newOwner.value.passport_copy instanceof File) formData.append('passport_copy', newOwner.value.passport_copy);
        
        if (newOwner.value.additionalDocuments && newOwner.value.additionalDocuments.length > 0) {
            newOwner.value.additionalDocuments.forEach((item, index) => {
                const file = item.file || item;
                if (file instanceof File) {
                    formData.append(`additional_documents[${index}]`, file);
                }
            });
        }

        // إنشاء المالك في قاعدة البيانات
        const createRes = await api.post('/listings/owners', formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        });
        const createdOwner = createRes.data?.data || createRes.data;
        if (!createdOwner?.id) throw new Error('Owner created but no ID returned');

        // ========== هنا الفرق بين البيع والإيجار ==========
        if (isRent) {
            // ✅ حالة الإيجار - تذهب إلى API mark-rented
            const payload = { 
                rented_by: typeChoice, 
                rented_date: rentedDate.value 
            };
            if (typeChoice === 'another_agent' && selectedAgent) {
                payload.agent_id = selectedAgent;
            }
            payload.owner_id = createdOwner.id;
            
            const response = await submitMarkRented(payload);
            
            if (response.data?.data || response.data?.status !== false) {
                property.value.status = 'rented';
                property.value.rented_by = typeChoice;
                property.value.rented_date = rentedDate.value;
                if (typeChoice === 'another_agent' && selectedAgent) {
                    property.value.rented_by_agent_id = selectedAgent;
                    const selectedAgentData = availableAgentsForRentedBy.value.find(a => a.id === selectedAgent);
                    property.value.rented_by_agent_name = selectedAgentData?.name;
                }
                property.value.rented_owner_id = createdOwner.id;
                proxy.$showNotification('New tenant added and property marked as rented!', 'success');
            }
            showRentedModal.value = false;  // إغلاق مودال الإيجار
        } else {
            // ✅ حالة البيع - تذهب إلى API mark-converted
            await api.post(`/listings/properties/${property.value.id}/soldBy`, {
                owner_id: createdOwner.id
            });
            
            const payload = { sold_by: typeChoice };
            if (typeChoice === 'another_agent' && selectedAgent) {
                payload.agent_id = selectedAgent;
            }
            
            const response = await submitMarkConverted(payload);
            
            if (response.data?.data || response.data?.status !== false) {
                property.value.status = 'converted';
                property.value.sold_by = typeChoice;
                if (typeChoice === 'another_agent' && selectedAgent) {
                    property.value.sold_by_agent_id = selectedAgent;
                    const selectedAgentData = availableAgentsForSoldBy.value.find(a => a.id === selectedAgent);
                    property.value.sold_by_agent_name = selectedAgentData?.name;
                }
                property.value.owner_id = createdOwner.id;
                proxy.$showNotification('New owner added and property marked as sold!', 'success');
            }
            showSoldOutModal.value = false; // إغلاق مودال البيع
        }
        
        // تنظيف البيانات
        showAddOwnerModal.value = false;
        if (isRent) {
            rentedByChoice.value = null;
            selectedRentedByAgent.value = null;
            rentedDate.value = '';
        } else {
            soldByChoice.value = null;
            selectedSoldByAgent.value = null;
        }
        resetNewOwnerForm();
        
    } catch (error) {
        handleApiError(error, 'Failed to add owner or mark as ' + (isRent ? 'rented' : 'sold'));
    } finally {
        isSubmittingOwner.value = false;
    }
};
const revertFromRented = async () => {
    const result = await Swal.fire({
        title: 'Revert from Rented?',
        text: 'This property will be reverted from rented status.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ffc107',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, Revert',
        cancelButtonText: 'Cancel'
    });

    if (!result.isConfirmed) return;

    try {
        const response = await api.patch(`/listings/properties/${property.value.id}/revert-rented`);
        
        if (response.data.status) {
            property.value.status = 'active';
            property.value.rented_by = null;
            property.value.rented_date = null;
            property.value.rented_by_agent_id = null;
            property.value.rented_owner_id = null;
            proxy.$showNotification('Property reverted from rented status successfully!', 'success');
            closeActionsDropdown();
        }
    } catch (error) {
        handleApiError(error, 'Failed to revert from rented');
    }
};
const openAddOwnerModal = (type = 'owner') => {
    console.log('🔓 openAddOwnerModal called with type:', type);
    console.log('soldByChoice:', soldByChoice.value);
    console.log('rentedByChoice:', rentedByChoice.value);
    
    addPersonType.value = type;
    
    if (type === 'tenant') {
        if (rentedByChoice.value === 'another_agent' && !selectedRentedByAgent.value) {
            proxy.$showNotification('Please select an agent first', 'warning');
            return;
        }
        if (!rentedDate.value) {
            proxy.$showNotification('Please select rented date', 'warning');
            return;
        }
    } else {
        if (soldByChoice.value === 'another_agent' && !selectedSoldByAgent.value) {
            proxy.$showNotification('Please select an agent first', 'warning');
            return;
        }
    }
    
    resetNewOwnerForm();
    showAddOwnerModal.value = true;
    console.log('✅ showAddOwnerModal set to true');
};

const resetNewOwnerForm = () => {
  newOwner.value = {
    salutation: '',
    first_name: '',
    last_name: '',
    email: '',
    phone_number: '',
    whatsapp_number: '',
    second_phone_number: '',
    nationality: '',
    residency_status: '',
    location_id: '',
    id_front: null,
    id_back: null,
    visa_copy: null,
    passport_copy: null,
    notes: '',
    additionalDocuments: []
  };
  ownerLocations.value = [];
};

const onlyLettersOwner = (field) => {
  newOwner.value[field] = newOwner.value[field].replace(/[^a-zA-Z\u0600-\u06FF\s]/g, '').replace(/[0-9\u0660-\u0669]/g, '');
};

const onlyNumbersOwner = (field) => {
  newOwner.value[field] = newOwner.value[field].replace(/[^0-9]/g, '');
};

const handleOwnerNationalityChange = (newNationality) => {
  if (newNationality === 'UAE') {
    newOwner.value.residency_status = 'resident';
    fetchOwnerLocations('resident');
  } else {
    newOwner.value.residency_status = '';
    newOwner.value.location_id = '';
    ownerLocations.value = [];
  }
};

const getOwnerLocationLabel = () => {
  if (newOwner.value.nationality === 'UAE') {
    return 'City';
  } else if (newOwner.value.residency_status === 'resident') {
    return 'Emirate';
  } else if (newOwner.value.residency_status === 'non_resident') {
    return 'Country';
  }
  return 'Location';
};

const getOwnerLocationPlaceholder = () => {
  if (newOwner.value.nationality === 'UAE') {
    return 'Select City';
  } else if (newOwner.value.residency_status === 'resident') {
    return 'Select Emirate';
  } else if (newOwner.value.residency_status === 'non_resident') {
    return 'Select Country';
  }
  return 'Select location';
};

const fetchOwnerLocations = async (residencyStatus) => {
  try {
    const response = await api.get(`/listings/owners/locations/available?residency_status=${residencyStatus}`);
    ownerLocations.value = response.data.data || response.data;
  } catch (error) {
    console.error("❌ Error fetching locations:", error);
    proxy.$showNotification("❌ Failed to load locations.", "error");
  }
};

watch(() => newOwner.value.residency_status, async (newStatus) => {
  if (newOwner.value.nationality === 'UAE') return;
  if (newStatus) {
    await fetchOwnerLocations(newStatus);
  } else {
    ownerLocations.value = [];
    newOwner.value.location_id = '';
  }
});

const MAX_OWNER_ADDITIONAL_SIZE = 10 * 1024 * 1024;
const ALLOWED_OWNER_ADDITIONAL_TYPES = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png', 'image/svg+xml'];

const handleOwnerAdditionalDocumentsUpload = (event) => {
  const files = event.target.files ? Array.from(event.target.files) : [];
  if (!files.length) return;
  const list = newOwner.value.additionalDocuments || [];
  for (const file of files) {
    if (file.size > MAX_OWNER_ADDITIONAL_SIZE) {
      proxy.$showNotification(`File "${file.name}" exceeds 10MB`, "error");
      continue;
    }
    if (!ALLOWED_OWNER_ADDITIONAL_TYPES.includes(file.type)) {
      proxy.$showNotification(`File "${file.name}" has invalid type. Use PDF, JPG, PNG, SVG.`, "error");
      continue;
    }
    list.push({ file, name: file.name });
  }
  newOwner.value.additionalDocuments = list;
  event.target.value = '';
};

const removeOwnerAdditionalDocument = (index) => {
  newOwner.value.additionalDocuments.splice(index, 1);
};

const handleOwnerFileUpload = (event, field) => {
  const file = event.target.files[0];
  if (file) {
    if (file.size > 5 * 1024 * 1024) {
      proxy.$showNotification("❌ File size must be less than 5MB", "error");
      event.target.value = '';
      return;
    }
    newOwner.value[field] = file;
    proxy.$showNotification(`✅ ${field.replace('_', ' ')} uploaded successfully`, "success");
  }
};



const markAsSold = async (soldBy, agentId = null) => {
    const soldByText = soldBy === 'oia' ? 'Oia' : 
                      soldBy === 'other_company' ? 'Other Company' :
                      soldBy === 'another_agent' ? 'Another Agent' : 
                      'you';
    
    showSoldOutModal.value = false;
    
    if (soldBy === 'another_agent' && !agentId) {
        proxy.$showNotification('Please select an agent', 'warning');
        return;
    }

    const result = await Swal.fire({
        title: `Mark as Sold by ${soldByText}?`,
        text: soldBy === 'another_agent' 
            ? `This property will be marked as sold by the selected agent.`
            : `This property will be marked as sold by ${soldByText}.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: `Yes, Mark as Sold`,
        cancelButtonText: 'Cancel'
    });

    if (!result.isConfirmed) return;

    try {
        const payload = { sold_by: soldBy };
        if (soldBy === 'another_agent' && agentId) {
            payload.agent_id = agentId;
        }
        
        const response = await submitMarkConverted(payload);
        
        if (response.data.status) {
            property.value.status = 'converted';
            property.value.sold_by = soldBy;
            if (soldBy === 'another_agent') {
                property.value.sold_by_agent_id = agentId;
                const selectedAgent = availableAgentsForSoldBy.value.find(a => a.id === agentId);
                property.value.sold_by_agent_name = selectedAgent?.name;
            }
            proxy.$showNotification(`Property marked as sold by ${soldByText}!`, 'success');
            selectedSoldByAgent.value = null;
        }
    } catch (error) {
        handleApiError(error, 'Failed to mark as sold');
    }
};

const revertFromConverted = async () => {
  const result = await Swal.fire({
    title: 'Revert from Sold Out?',
    text: 'This property will be reverted from sold out status.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ffc107',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, Revert',
    cancelButtonText: 'Cancel'
  });

  if (!result.isConfirmed) return;

  try {
    const response = await api.patch(`/listings/properties/${property.value.id}/revert-converted`);
    
    if (response.data.status) {
      property.value.status = 'active';
      property.value.sold_by = null;
      proxy.$showNotification('Property reverted from sold out status successfully!', 'success');
      closeActionsDropdown();
    }
  } catch (error) {
    handleApiError(error, 'Failed to revert from sold out');
  }
};

 const agentProfileOpen = ref(false);
 const agentProfileId = ref(null);

 const goToAgentDetails = (agentId) => {
  // Inside the property popup, show the agent in the profile popup instead of leaving the page.
  if (isEmbedded.value) {
    agentProfileId.value = agentId;
    agentProfileOpen.value = true;
    return;
  }
  router.push(`/users/${agentId}`);

};

    const openChatWithAgent = () => {
      if (!canUsePropertyChat.value) return;
      if (!getCurrentUser()) {
        Swal.fire({ title: 'Please log in', text: 'You need to be logged in to start a chat.', icon: 'info' });
        return;
      }
      const p = property.value;
      if (!p?.agent) {
        Swal.fire({ title: 'No agent', text: 'This property has no agent assigned.', icon: 'info' });
        return;
      }
      const agent = {
        id: p.agent.id,
        name: p.agent.name || p.agent.email,
        email: p.agent.email,
        avatar: p.agent.avatar_url || p.agent.avatar || null,
      };
      const context = {
        propertyId: p.id ?? null,
        title: p.title || p.name || p.reference_number || p.reference || `Property #${p.id ?? ''}`,
        reference: p.reference_number || p.reference || p.ref_no || p.unit_ref || '',
        location: [p?.project?.title || p?.project?.name, p?.area?.area_title || p?.area?.title || p?.area?.name].filter(Boolean).join(' - '),
        price: p?.price !== undefined && p?.price !== null && p?.price !== ''
          ? `${Number(String(p.price).replace(/,/g, '')).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${p?.currency || 'AED'}`
          : '',
      };
      if (typeof window.__openPropertyChat === 'function') {
        window.__openPropertyChat(agent, p.id ?? null, context);
        return;
      }
      chatAgent.value = agent;
      chatListingId.value = p.id ?? null;
      showChatPopup.value = true;
    };

    // Real-time updates methods
    const listenForAccessRequestUpdates = () => {
      const user = JSON.parse(localStorage.getItem('user'));
      if (!user || !window.Echo) {
        console.log('❌ User or Echo not available for real-time updates');
        return;
      }

      console.log('🔔 PropertyDetails: Listening for access request updates');

      const userChannel = window.Echo.private(`user.${user.id}`);
      userChannel.listen('.access.request.updated', (event) => {
        console.log('🎉 PropertyDetails: Received user update:', event);
        if (event.listing_id == currentListingId.value) {
          handleAccessRequestUpdate(event);
        }
      });

      const listingChannel = window.Echo.private(`listing.${currentListingId.value}`);
      listingChannel.listen('.access.request.updated', (event) => {
        console.log('🎉 PropertyDetails: Received listing update:', event);
        handleAccessRequestUpdate(event);
      });

      echoListeners.value.push(userChannel, listingChannel);
    };

    const handleAccessRequestUpdate = (event) => {
      console.log('🔄 PropertyDetails: Handling update:', event);
      
      if (event.request_type === 'unit_number') {
        requestStatus.value.unit_number_status = event.status;
        
        if (event.status === 'approved') {
          requestStatus.value.unit_number_approved_at = formatDateTime(event.responded_at);
        } else if (event.status === 'rejected') {
          requestStatus.value.unit_number_rejected_at = formatDateTime(event.responded_at);
        }
        
      } else if (event.request_type === 'owner_data') {
        requestStatus.value.owner_info_status = event.status;
        
        if (event.status === 'approved') {
          requestStatus.value.owner_info_approved_at = formatDateTime(event.responded_at);
        } else if (event.status === 'rejected') {
          requestStatus.value.owner_info_rejected_at = formatDateTime(event.responded_at);
        }
      }
      
      showRealTimeNotification(event);
      
      if (event.status === 'approved' || event.status === 'rejected') {
        setTimeout(() => {
          fetchRequestStatus();
        }, 1000);
      }
    };

    const showRealTimeNotification = (event) => {
      const messages = {
        'requested': 'New request submitted',
        'approved': `Your ${event.request_type} request was approved! 🎉`,
        'rejected': `Your ${event.request_type} request was rejected`,
        'cancelled': 'Request cancelled'
      };
      
      const type = event.status === 'approved' ? 'success' : 
                  event.status === 'rejected' ? 'warning' : 'info';
      
      const message = messages[event.action_type] || `Request ${event.status}`;
      
      proxy.$showNotification(message, type);

      if (event.status === 'rejected') {
        setTimeout(() => {
          proxy.$showNotification('You can request again if needed', 'info');
        }, 2000);
      }
    };

    const cleanupEchoListeners = () => {
      echoListeners.value.forEach(listener => {
        if (listener && typeof listener.stopListening === 'function') {
          listener.stopListening('.access.request.updated');
        }
      });
      echoListeners.value = [];
    };

    // Hero image first (big image), then the rest by their saved order.
    // No hero → plain gallery order, so the first ordered image is the big one.
    const orderGalleryWithHero = (images, heroUrl) => {
      const storagePath = (url) => {
        const s = String(url || '');
        const i = s.indexOf('/storage/');
        return i >= 0 ? s.slice(i + '/storage/'.length) : s;
      };
      // Some listings have the same file saved in several gallery rows — show each file once
      // (otherwise it repeats in the big/small images, the lightbox and the offer gallery).
      const seen = new Set();
      const list = (Array.isArray(images) ? [...images] : [])
        .sort((a, b) => (Number(a?.order) || 0) - (Number(b?.order) || 0))
        .filter((img) => {
          const key = storagePath(img?.image_url) || `id:${img?.id}`;
          if (seen.has(key)) return false;
          seen.add(key);
          return true;
        });
      if (!heroUrl) return list;

      const heroPath = storagePath(heroUrl);
      const heroIndex = list.findIndex((img) => storagePath(img?.image_url) === heroPath);

      if (heroIndex > 0) {
        list.unshift(list.splice(heroIndex, 1)[0]);
      } else if (heroIndex === -1 && !list.length) {
        // Hero is not a gallery file. Listings created before the fix stored a second copy
        // of the first gallery photo as the hero (different path, same photo), so with
        // gallery photos we skip it — otherwise it shows big and again as a small image
        // (and twice in the offer). Only a listing with no gallery shows the hero alone.
        list.unshift({
          id: 'hero',
          name: 'hero',
          image_url: heroUrl,
          image_url_final: `${window.location.origin}/image/watermark?path=${encodeURIComponent(heroPath)}`,
          order: -1,
        });
      }
      return list;
    };

    // Main data fetching
    // Settles after the first property load (success or not); buildOfferPdf waits on it.
    let resolvePropertyLoaded;
    const propertyLoaded = new Promise((resolve) => { resolvePropertyLoaded = resolve; });

    const fetchProperty = async () => {
      try {
        loading.value = true;
        error.value = null;
        const propertyId = currentListingId.value;
        
        const response = await api.get(`/listings/properties/${propertyId}`);
        
        if (response.data.status) {
          const data = response.data.data;
          data.gallery_images = orderGalleryWithHero(data.gallery_images, data.hero_image);
          property.value = data;
        //   console.log(response.data.data);
        //   console.log('Property Data:', property.value);
          // console.log('Area Data:', property.value.area);
          // console.log('Area Hierarchy:', property.value.area?.hierarchy);
          // console.log('Area Parent:', property.value.area?.parent);
          //       console.log('📦 Additional features:', property.value.additional_features);

          if (property.value.gallery_images && property.value.gallery_images.length > 0) {
            currentMainImage.value = getImageUrl(property.value.main_image);
            galleryMainIndex.value = 0;
          }
          if (props.offerOnly) return;

          const hasAccess = checkAccessAndRedirect();
          if (!hasAccess) {
            return;
          }

          // Show the listing as soon as the property itself arrives. Agent updates,
          // viewings and request status used to load one after another before the page
          // appeared; now they load together in the background (the panels have their own
          // spinners). Callers that await fetchProperty() still wait for all of them.
          // markKanbanReady() also drops the app's full-page logo loader for /property-details/.
          loading.value = false;
          markKanbanReady();
          await Promise.allSettled([
            fetchInternalUpdates(),
            fetchApprovedViewings(),
            fetchRequestStatus(),
          ]);
        } else {
          throw new Error(response.data.message || 'Failed to fetch property');
        }
      } catch (err) {
        handleApiError(err, 'Failed to load property details');
      } finally {
        loading.value = false;
        if (!props.offerOnly) markKanbanReady();
        resolvePropertyLoaded();
      }
    };

    // Sync property agent to sessionStorage so global "Chat with Agent" (App.vue) can open chat
    const formatChatPrice = (value, currency = 'AED') => {
      if (value === undefined || value === null || value === '') return ''
      const numeric = typeof value === 'number'
        ? value
        : Number(String(value).replace(/,/g, ''))

      if (Number.isNaN(numeric)) return `${value} ${currency}`
      return `${numeric.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${currency}`
    }

    watch(property, (p) => {
      // Off-screen offer builds must not repoint the global "Chat with Agent".
      if (p?.agent && !props.offerOnly) {
        try {
          const propertyContext = {
            propertyId: p.id ?? null,
            title: p.title || p.name || p.reference_number || `Property #${p.id ?? ''}`,
            reference: p.reference_number || p.reference || '',
            location: [p?.project?.name, p?.area?.title || p?.area?.name].filter(Boolean).join(' - '),
            price: formatChatPrice(p?.price, p?.currency || 'AED'),
          };
          sessionStorage.setItem('propertyChatAgent', JSON.stringify({
            id: p.agent.id,
            name: p.agent.name || p.agent.email,
            email: p.agent.email,
            avatar: p.agent.avatar_url || p.agent.avatar || null,
          }));
          sessionStorage.setItem('propertyChatListingId', String(p.id ?? ''));
          sessionStorage.setItem('propertyChatContext', JSON.stringify(propertyContext));
        } catch (_) {}
      } else {
        sessionStorage.removeItem('propertyChatAgent');
        sessionStorage.removeItem('propertyChatListingId');
        sessionStorage.removeItem('propertyChatContext');
      }
    }, { immediate: true });

    // Comments system methods
    const fetchComments = async () => {
      try {
        loadingComments.value = true;
        const response = await api.get(`/listings/${currentListingId.value}/comments`);
        
        if (response.data.status) {
          comments.value = response.data.data;
        }
      } catch (error) {
        console.error('Error fetching comments:', error);
        proxy.$showNotification('Failed to load comments', 'error');
      } finally {
        loadingComments.value = false;
      }
    };

    const fetchCommentsStats = async () => {
      try {
        const response = await api.get(`/listings/${currentListingId.value}/comments/stats`);
        
        if (response.data.status) {
          commentsStats.value = response.data.data;
        }
      } catch (error) {
        console.error('Error fetching comments stats:', error);
      }
    };

    const getRatingPercentage = (rating) => {
      if (!commentsStats.value?.rating_distribution) return 0;
      
      const ratingData = commentsStats.value.rating_distribution.find(r => r.rating === rating);
      const total = commentsStats.value.rating_distribution.reduce((sum, r) => sum + r.count, 0);
      
      return ratingData ? (ratingData.count / total) * 100 : 0;
    };

    const getRatingCount = (rating) => {
      if (!commentsStats.value?.rating_distribution) return 0;
      
      const ratingData = commentsStats.value.rating_distribution.find(r => r.rating === rating);
      return ratingData ? ratingData.count : 0;
    };

    const submitComment = async () => {
      if (!newComment.value.text.trim()) return;
      
      try {
        submittingComment.value = true;
        
        const response = await api.post(`/listings/${currentListingId.value}/comments`, {
          comment: newComment.value.text,
          rating: newComment.value.rating || null
        });
        
        if (response.data.status) {
          proxy.$showNotification('Comment added successfully!', 'success');
          comments.value.unshift(response.data.data);
          newComment.value = { text: '', rating: 0 };
          await fetchCommentsStats();
        }
      } catch (error) {
        handleApiError(error, 'Failed to submit comment');
      } finally {
        submittingComment.value = false;
      }
    };

    const toggleReply = (commentId) => {
      activeReply.value = activeReply.value === commentId ? null : commentId;
      replyText.value = '';
    };

    const cancelReply = () => {
      activeReply.value = null;
      replyText.value = '';
    };

    const submitReply = async (parentId) => {
      if (!replyText.value.trim()) return;
      
      try {
        const response = await api.post(`/listings/${currentListingId.value}/comments`, {
          comment: replyText.value,
          parent_id: parentId
        });
        
        if (response.data.status) {
          proxy.$showNotification('Reply added successfully!', 'success');
          
          // Find the parent comment and add the reply
          const parentComment = comments.value.find(c => c.id === parentId);
          if (parentComment) {
            if (!parentComment.replies) {
              parentComment.replies = [];
            }
            parentComment.replies.push(response.data.data);
          }
          
          activeReply.value = null;
          replyText.value = '';
          await fetchCommentsStats();
        }
      } catch (error) {
        handleApiError(error, 'Failed to submit reply');
      }
    };

    const editComment = (comment) => {
      editingComment.value = comment;
      newComment.value.text = comment.comment;
      newComment.value.rating = comment.rating || 0;
      
      // Scroll to comment form
      document.querySelector('.add-comment-form')?.scrollIntoView({ behavior: 'smooth' });
    };

    const updateComment = async () => {
      if (!newComment.value.text.trim()) return;
      
      try {
        const response = await api.put(`/listings/comments/${editingComment.value.id}`, {
          comment: newComment.value.text,
          rating: newComment.value.rating || null
        });
        
        if (response.data.status) {
          proxy.$showNotification('Comment updated successfully!', 'success');
          
          // Update the comment in the list
          if (editingComment.value.parent_id) {
            // This is a reply
            const parentComment = comments.value.find(c => 
              c.replies?.some(r => r.id === editingComment.value.id)
            );
            if (parentComment) {
              const replyIndex = parentComment.replies.findIndex(r => r.id === editingComment.value.id);
              if (replyIndex !== -1) {
                parentComment.replies[replyIndex] = response.data.data;
              }
            }
          } else {
            // This is a main comment
            const commentIndex = comments.value.findIndex(c => c.id === editingComment.value.id);
            if (commentIndex !== -1) {
              comments.value[commentIndex] = response.data.data;
            }
          }
          
          editingComment.value = null;
          newComment.value = { text: '', rating: 0 };
        }
      } catch (error) {
        handleApiError(error, 'Failed to update comment');
      }
    };

    const deleteComment = async (commentId) => {
      const result = await Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'Cancel'
      });

      if (!result.isConfirmed) return;

      try {
        const response = await api.delete(`/listings/comments/${commentId}`);
        
        if (response.data.status) {
          proxy.$showNotification('Comment deleted successfully!', 'success');
          
          // Remove the comment from the list
          let commentFound = false;
          
          // Check main comments
          const mainIndex = comments.value.findIndex(c => c.id === commentId);
          if (mainIndex !== -1) {
            comments.value.splice(mainIndex, 1);
            commentFound = true;
          } else {
            // Check replies
            for (const comment of comments.value) {
              if (comment.replies) {
                const replyIndex = comment.replies.findIndex(r => r.id === commentId);
                if (replyIndex !== -1) {
                  comment.replies.splice(replyIndex, 1);
                  commentFound = true;
                  break;
                }
              }
            }
          }
          
          await fetchCommentsStats();
        }
      } catch (error) {
        handleApiError(error, 'Failed to delete comment');
      }
    };

    const canEditComment = (comment) => {
      const currentUser = proxy.$store?.state?.auth?.user;
      return currentUser && currentUser.id === comment.user_id;
    };

    const formatCommentDate = (dateString) => {
      const date = new Date(dateString);
      const now = new Date();
      const diffTime = Math.abs(now - date);
      const diffDays = Math.floor(diffTime / (1000 * 60 * 60 * 24));
      
      if (diffDays === 0) {
        return 'Today';
      } else if (diffDays === 1) {
        return 'Yesterday';
      } else if (diffDays < 7) {
        return `${diffDays} days ago`;
      } else {
        return date.toLocaleDateString('en-US', {
          year: 'numeric',
          month: 'short',
          day: 'numeric'
        });
      }
    };

    const formatDateTime = (dateString) => {
      if (!dateString) return '';
      
      const date = new Date(dateString);
      const now = new Date();
      const diffMs = now - date;
      const diffMins = Math.floor(diffMs / 60000);
      const diffHours = Math.floor(diffMs / 3600000);
      const diffDays = Math.floor(diffMs / 86400000);
      
      if (diffMins < 60) {
        return `${diffMins} min${diffMins !== 1 ? 's' : ''} ago`;
      } else if (diffHours < 24) {
        return `${diffHours} hour${diffHours !== 1 ? 's' : ''} ago`;
      } else if (diffDays < 7) {
        return `${diffDays} day${diffDays !== 1 ? 's' : ''} ago`;
      } else {
        return date.toLocaleDateString('en-US', {
          month: 'short',
          day: 'numeric',
          hour: '2-digit',
          minute: '2-digit'
        });
      }
    };

    // Request methods
    const sendAccessRequest = async (requestType, reason) => {
      try {
        loadingRequest.value = true;
        showRequestSending(requestType);
        
        const formData = new FormData();
        formData.append('request_type', requestType);
        formData.append('reason', reason);
        formData.append('listing_id', property.value.id);

        const response = await api.post(`/listings/access-requests/${property.value.id}/request`, formData, {
          headers: {
            'Content-Type': 'multipart/form-data'
          }
        });
        
        if (response.data.status) {
          const message = requestType === 'unit_number' 
            ? 'Unit number request sent successfully!' 
            : 'Owner info request sent successfully!';
          
          proxy.$showNotification(message, 'success');
          playRequestSentFx(requestType, { agent: property.value?.agent?.name });
          await fetchRequestStatus();
        } else {
          throw new Error(response.data.message || 'Failed to send request');
        }
      } catch (err) {
        handleApiError(err, 'Failed to send request');
      } finally {
        hideRequestSending();
        loadingRequest.value = false;
      }
    };

    const requestUnitNumber = async () => {
      try {
        loadingRequest.value = true;
        showRequestSending('unit_number');
        
        const response = await api.post(`/listings/access-requests/${property.value.id}/request`, {
          request_type: 'unit_number',
          reason: 'Requesting unit number for property details'
        });
        
        if (response.data.status) {
          proxy.$showNotification('Unit number request sent successfully!', 'success');
          playRequestSentFx('unit_number', { agent: property.value?.agent?.name });
          
          requestStatus.value.unit_number_status = 'pending';
          requestStatus.value.unit_number_requested_at = new Date().toISOString();
          
          await fetchRequestStatus();
          
          closeActionsDropdown();
        }
      } catch (err) {
        handleApiError(err, 'Failed to send unit number request');
      } finally {
        hideRequestSending();
        loadingRequest.value = false;
      }
    };

    const requestOwnerInfo = async () => {
      try {
        loadingRequest.value = true;
        showRequestSending('owner_data');
        
        const response = await api.post(`/listings/access-requests/${property.value.id}/request`, {
          request_type: 'owner_data',
          reason: 'Requesting owner information for contact purposes'
        });
        
        if (response.data.status) {
          proxy.$showNotification('Owner info request sent successfully!', 'success');
          playRequestSentFx('owner_data', { agent: property.value?.agent?.name });
          
          requestStatus.value.owner_info_status = 'pending';
          requestStatus.value.owner_info_requested_at = new Date().toISOString();
          
          await fetchRequestStatus();
          
          closeActionsDropdown();
        }
      } catch (err) {
        handleApiError(err, 'Failed to send owner info request');
      } finally {
        hideRequestSending();
        loadingRequest.value = false;
      }
    };
const cancelRequestType = ref('');
const cancelReason = ref('');
const cancellingSpecificRequest = ref(false);
    const cancelRequest = async (requestType) => {
 
  
  const requestName =
  requestType === 'unit_number'
    ? 'Unit Number'
    : requestType === 'viewing'
    ? 'Viewing'
    : 'Owner Information';

  
  // Same answers as before (confirm = cancel the request); only the look changed.
  void requestName;
  const result = await Swal.fire(cancelConfirmOptions(requestType, property.value?.agent?.name));

  if (!result.isConfirmed) return;

  try {
    cancellingRequest.value = true;
    
    const response = await api.post(`/listings/access-requests/${property.value.id}/cancel`, {
      request_type: requestType
    });
    
    if (response.data.status) {
      proxy.$showNotification('Request cancelled successfully!', 'success');
      
      if (requestType === 'unit_number') {
        requestStatus.value.unit_number_status = null;
      } else if (requestType === 'owner_data') {
        requestStatus.value.owner_info_status = null;
      }
      
      await fetchRequestStatus();
      closeActionsDropdown();
    }
  } catch (err) {
    handleApiError(err, 'Failed to cancel request');
  } finally {
    cancellingRequest.value = false;
  }
};
const showCancelViewingModal = ref(false);
const openCancelModal = (event) => {
  console.log('openCancelModal called');
  
  if (event) {
    event.preventDefault();
    event.stopPropagation();
  }
  
  ensureCancelRequestStyles();
  setTimeout(() => {
    showCancelViewingModal.value = true;
    cancelRequestType.value = 'viewing';
    cancelReason.value = '';
    closeActionsDropdown();
  }, 10);
  
  console.log('showCancelViewingModal will be set to true after delay');
};
const closeCancelReasonModal = () => {
  showCancelViewingModal.value = false;
  cancelReason.value = '';
  cancellingSpecificRequest.value = false;
};


    const refreshRequests = async () => {
      loadingRequest.value = true;
      try {
        await fetchRequestStatus();
        proxy.$showNotification('Status updated', 'success');
      } catch (err) {
        console.error('Refresh error:', err);
      } finally {
        loadingRequest.value = false;
      }
    };

    // Edit and Delete functions
    const editProperty = () => {
      router.push(`/properties/${property.value.id}/edit`);
    };

    const confirmDeleteProperty = async () => {
      const result = await Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'Cancel'
      });

      if (result.isConfirmed) {
        await deleteProperty();
      }
    };

    const deleteProperty = async () => {
      try {
        loading.value = true;
        const response = await api.delete(`/listings/properties/${property.value.id}`);
        
        if (response.data.status) {
          await Swal.fire({
            title: 'Deleted!',
            text: 'Property has been deleted successfully.',
            icon: 'success',
            confirmButtonColor: 'var(--color-primary)',
            timer: 2000,
            showConfirmButton: false
          });
          if (isEmbedded.value) {
            emit('deleted', property.value.id);
          } else {
            router.push('/my-listing');
          }
        } else {
          throw new Error(response.data.message || 'Failed to delete property');
        }
      } catch (err) {
        handleApiError(err, 'Failed to delete property');
      } finally {
        loading.value = false;
      }
    };

    // Owner modal functions
    const openOwnerDetailsModal = () => {
      showOwnerDetailsModal.value = true;
    };

    const copyOwnerModalInfo = () => {
      const owner = getOwnerDataForModal();
      if (!owner) return;
      
      const info = `
Owner Information:
Name: ${owner.full_name || 'N/A'}
Phone: ${owner.phone_number || 'N/A'}
Email: ${owner.email || 'N/A'}
${owner.nationality ? `Nationality: ${owner.nationality}` : ''}
${owner.emirates_id ? `Emirates ID: ${owner.emirates_id}` : ''}
${owner.passport_number ? `Passport: ${owner.passport_number}` : ''}
${owner.address ? `Address: ${owner.address}` : ''}
      `.trim();
      
      copyToClipboard(info, 'Owner Information');
    };

    const copyToClipboard = async (text, type = 'Text') => {
      try {
        await navigator.clipboard.writeText(text);
        await Swal.fire({
          title: 'Copied!',
          text: `${type} has been copied to clipboard.`,
          icon: 'success',
          timer: 1500,
          showConfirmButton: false
        });
      } catch (err) {
        console.error('Failed to copy:', err);
        proxy.$showNotification('Failed to copy to clipboard', 'error');
      }
    };

    // Contact functions
    const callOwner = (phoneNumber) => {
      if (!phoneNumber) {
        Swal.fire({
          title: 'Phone Not Available',
          text: 'Phone number is not available for this owner.',
          icon: 'warning',
          confirmButtonColor: 'var(--color-primary)'
        });
        return;
      }
      window.open(`tel:${phoneNumber}`, '_self');
    };

    const emailOwner = (email) => {
      if (!email) {
        Swal.fire({
          title: 'Email Not Available',
          text: 'Email address is not available for this owner.',
          icon: 'warning',
          confirmButtonColor: 'var(--color-primary)'
        });
        return;
      }
      window.open(`mailto:${email}`, '_blank');
    };

    const whatsappOwner = (phoneNumber) => {
      if (!phoneNumber) {
        Swal.fire({
          title: 'Phone Not Available',
          text: 'Phone number is not available for WhatsApp.',
          icon: 'warning',
          confirmButtonColor: 'var(--color-primary)'
        });
        return;
      }
      const message = `Hello, I'm interested in your property at ${property.value.title}`;
      window.open(`https://wa.me/${phoneNumber}?text=${encodeURIComponent(message)}`, '_blank');
    };

    // Image functions — relative /storage/ paths (Laravel asset() host can disagree with the SPA origin)
    const getImageUrl = (path) => {
      if (!path) return '/default-property.jpg';
      if (path.includes('/storage/http://') || path.includes('/storage/https://')) {
        const urlParts = path.split('/storage/');
        return urlParts[1] || urlParts[0];
      }
      if (path.startsWith('http://') || path.startsWith('https://')) {
        try {
          const parsed = new URL(path);
          // Keep watermark / API image routes as-is; only rewrite public disk URLs to this origin
          if (parsed.pathname.includes('/storage/')) {
            const pageOrigin = typeof window !== 'undefined' ? window.location.origin : '';
            const badLocal = /^(127\.0\.0\.1|localhost)$/i.test(parsed.hostname);
            if (pageOrigin && (badLocal || parsed.origin !== pageOrigin)) {
              return `${pageOrigin}${parsed.pathname}${parsed.search}`;
            }
          }
        } catch { /* keep original */ }
        return path;
      }
      if (path.startsWith('/storage/')) return path;
      return `/storage/${path}`;
    };

    const getFirstGalleryImage = () => {
      if (property.value?.gallery_images?.length > 0) {
        return getImageUrl(property.value.gallery_images[0].image_url_final);
      }
      return '/default-property.jpg';
    };

    const getMainGalleryImage = () => {
      const images = property.value?.gallery_images;
      if (!images?.length) return '/default-property.jpg';
      const idx = Math.min(Math.max(galleryMainIndex.value, 0), images.length - 1);
      return getImageUrl(images[idx].image_url_final);
    };

    /** Figma tall column: gallery indices 1–2. */
    const getGalleryTallTiles = () => {
      const images = property.value?.gallery_images || [];
      return images.slice(1, 3).map((image, i) => ({ image, index: i + 1 }));
    };

    /** Figma bottom row: gallery indices 3–5; last tile shows remaining when total > 6. */
    const getGallerySmallTiles = () => {
      const images = property.value?.gallery_images || [];
      const total = images.length;
      const tiles = images.slice(3, 6).map((image, i) => ({
        image,
        index: i + 3,
        moreCount: 0,
      }));
      if (tiles.length && total > 6) {
        tiles[tiles.length - 1].moreCount = total - 6;
      }
      return tiles;
    };

    const getGalleryThumbnails = () => {
      if (!property.value?.gallery_images) return [];
      return property.value.gallery_images.slice(1, 3);
    };

    // Gallery methods
    const setMainImage = (image) => {
      currentMainImage.value = image;
    };

    const nextMainGalleryImage = () => {
      const len = property.value?.gallery_images?.length || 0;
      if (len < 2) return;
      galleryMainIndex.value = (galleryMainIndex.value + 1) % len;
    };

    const prevMainGalleryImage = () => {
      const len = property.value?.gallery_images?.length || 0;
      if (len < 2) return;
      galleryMainIndex.value = (galleryMainIndex.value - 1 + len) % len;
    };

    const openLightbox = (index) => {
      if (!property.value?.gallery_images || property.value.gallery_images.length === 0) {
        Swal.fire({
          title: 'No Images',
          text: 'No gallery images available for this property.',
          icon: 'warning',
          confirmButtonColor: 'var(--color-primary)'
        });
        return;
      }
      currentImageIndex.value = index;
      showLightbox.value = true;
      document.body.style.overflow = 'hidden';
    };

    const closeLightbox = () => {
      showLightbox.value = false;
      document.body.style.overflow = 'auto';
    };

    const nextImage = () => {
      if (property.value?.gallery_images && currentImageIndex.value < property.value.gallery_images.length - 1) {
        currentImageIndex.value++;
      }
    };

    const prevImage = () => {
      if (currentImageIndex.value > 0) {
        currentImageIndex.value--;
      }
    };

    const setCurrentImage = (index) => {
      currentImageIndex.value = index;
    };

    // Utility functions
    const handleApiError = (error, defaultMessage = 'An error occurred') => {
      console.error('API Error:', error);
      
      const errorMessage = error.response?.data?.message || 
                      error.message || 
                      defaultMessage;
      
      proxy.$showNotification(errorMessage, 'error');
      error.value = errorMessage;
      
      if (error.response?.status === 404 && !isEmbedded.value) {
        setTimeout(() => {
          router.push('/listings/properties');
        }, 3000);
      }
    };

    const handleAvatarError = (event) => {
      event.target.src = 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png';
    };

    const getLocationLabel = () => {
      const owner = getOwnerDataForModal();
      if (!owner) return 'Location';
      if (owner.nationality === 'UAE') {
        return 'Country';
      } else if (owner.residency_status === 'resident') {
        return 'Emirate';
      } else if (owner.residency_status === 'non_resident') {
        return 'Country';
      }
      return 'Location';
    };

    const viewDocument = (documentUrl) => {
      if (documentUrl) {
        window.open(documentUrl, '_blank');
      } else {
        proxy.$showNotification('Document not available', 'warning');
      }
    };

    const formatPrice = (price) => {
      if (!price) return '0';
      return new Intl.NumberFormat('en-US').format(price);
    };

    

    const handleKeydown = (event) => {
      if (!showLightbox.value) return;
      switch(event.key) {
        case 'Escape': closeLightbox(); break;
        case 'ArrowLeft': prevImage(); break;
        case 'ArrowRight': nextImage(); break;
      }
    };

  const PDF_CONFIG = {
  pageWidth: 210,   
  pageHeight: 148, 
  margin: 0,
  contentHeight: 128,
};

// Cache: stores icon URL → PNG data URL (rasterized via canvas)
const svgIconCache = {};

// Load any image URL into a canvas and return a PNG data URL.
// Works for SVG, PNG, JPG. No fetch needed — browser handles loading.
const imgUrlToPng = (url, size = 80) => {
  return new Promise((resolve) => {
    let settled = false;
    const finish = (value) => {
      if (settled) return;
      settled = true;
      resolve(value);
    };
    const timer = setTimeout(() => finish(null), 6000);
    const img = new Image();
    img.crossOrigin = 'anonymous';
    img.onload = () => {
      clearTimeout(timer);
      try {
        const canvas = document.createElement('canvas');
        canvas.width = size;
        canvas.height = size;
        canvas.getContext('2d').drawImage(img, 0, 0, size, size);
        finish(canvas.toDataURL('image/png'));
      } catch (e) {
        console.warn('Canvas draw failed:', url, e.message);
        finish(null);
      }
    };
    img.onerror = () => {
      clearTimeout(timer);
      console.warn('Image load failed:', url);
      finish(null);
    };
    img.src = url;
  });
};

// Mobile-only PDF optimization: every slide's background is a full-resolution property
// photo (often several MB straight off a phone camera). html2canvas has to decode and
// rasterize every one of those into the offscreen canvas, which is what actually stalls
// out past the 90s watchdog on mobile — desktop just has the CPU/memory to absorb it.
// pdfMobileMode gates a downscaled-JPEG cache that pdfImg() swaps in transparently, only
// while generating a PDF on mobile; desktop keeps the original full-quality images.
let pdfMobileMode = false;
let offerPdfInFlight = false;
const pdfImageCache = {};

// Desktop gets the same treatment at print quality: every offer photo is fetched in
// parallel up front and downscaled to DESKTOP_PDF_IMAGE_WIDTH (= slide width at the
// html2canvas scale of 2, so no visible loss). html2canvas then works from in-memory
// data URLs instead of downloading + decoding multi-MB originals slide after slide,
// which is what made desktop offers take minutes and time out on slower connections.
let pdfDesktopMode = false;
const pdfDesktopImageCache = {};
const DESKTOP_PDF_IMAGE_WIDTH = 1600;

// 1x1 transparent GIF — used when a source image can't be fetched/resized in time, so
// html2canvas never gets handed the original (possibly slow/large/CORS-blocked) network
// URL as a fallback. A blank slide background beats one that hangs the whole render.
const PDF_BLANK_IMG = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBTAA7';

const resizeImageToDataUrl = (url, maxWidth = 720, quality = 0.6, timeoutMs = 5000, resizeQuality = 'low') => new Promise((resolve) => {
  if (!url) return resolve(null);
  let settled = false;
  const finish = (value) => {
    if (settled) return;
    settled = true;
    resolve(value);
  };
  const timer = setTimeout(() => finish(null), timeoutMs);

  const paintSource = (source, naturalW, naturalH) => {
    const scale = Math.min(1, maxWidth / (naturalW || maxWidth));
    const w = Math.max(1, Math.round((naturalW || maxWidth) * scale));
    const h = Math.max(1, Math.round((naturalH || maxWidth) * scale));
    const canvas = document.createElement('canvas');
    canvas.width = w;
    canvas.height = h;
    canvas.getContext('2d').drawImage(source, 0, 0, w, h);
    const data = canvas.toDataURL('image/jpeg', quality);
    canvas.width = 0;
    canvas.height = 0;
    if (typeof source.close === 'function') source.close();
    return data;
  };

  const loadWithImage = () => {
    if (settled) return;
    const img = new Image();
    img.crossOrigin = 'anonymous';
    img.onload = () => {
      clearTimeout(timer);
      try {
        finish(paintSource(img, img.naturalWidth || img.width, img.naturalHeight || img.height));
      } catch (e) {
        console.warn('PDF image resize failed:', url, e?.message);
        finish(null);
      }
    };
    img.onerror = () => {
      clearTimeout(timer);
      finish(null);
    };
    img.src = url;
  };

  // Decode a smaller bitmap off the main image element when the browser supports it.
  // Full-size listing photos are what freeze the property page on a phone.
  const loadWithBitmap = async () => {
    if (typeof createImageBitmap !== 'function') return false;
    const response = await fetch(url, { mode: 'cors' });
    if (!response.ok) return false;
    const blob = await response.blob();
    let bitmap;
    try {
      bitmap = await createImageBitmap(blob, { resizeWidth: maxWidth, resizeQuality });
    } catch {
      bitmap = await createImageBitmap(blob);
    }
    if (settled) {
      bitmap.close?.();
      return true;
    }
    clearTimeout(timer);
    finish(paintSource(bitmap, bitmap.width, bitmap.height));
    return true;
  };

  loadWithBitmap().then((done) => {
    if (!done) loadWithImage();
  }).catch(() => loadWithImage());
});

// Swap in the downscaled version of an already-resolved image URL when in mobile PDF
// mode. Never falls back to the original URL — if resizing failed, timed out, or wasn't
// cached, that original fetch is exactly what was slow/stuck in the first place, so
// html2canvas would just hit the same wall again. A blank background is the safe fallback.
const pdfImg = (resolvedUrl) => {
  if (!resolvedUrl) return resolvedUrl;
  // Desktop: use the downscaled copy when we have one, otherwise the original (as before).
  if (pdfDesktopMode) return pdfDesktopImageCache[resolvedUrl] || resolvedUrl;
  if (!pdfMobileMode) return resolvedUrl;
  return pdfImageCache[resolvedUrl] || PDF_BLANK_IMG;
};

/** Desktop offer: fetch + downscale every offer photo, a few at a time, in parallel. */
const preloadDesktopOfferImages = async (concurrency = 4) => {
  const urls = collectOfferImageUrls().filter((u) => u && !pdfDesktopImageCache[u]);
  let next = 0;
  const worker = async () => {
    while (next < urls.length) {
      const url = urls[next++];
      const data = await resizeImageToDataUrl(url, DESKTOP_PDF_IMAGE_WIDTH, 0.88, 20000, 'high');
      if (data) pdfDesktopImageCache[url] = data;
    }
  };
  await Promise.all(Array.from({ length: Math.min(concurrency, urls.length) }, worker));
};

const collectOfferImageUrls = () => {
  const urls = new Set();
  const push = (u) => { if (u) urls.add(u); };

  push(getMainImage());
  (property.value?.gallery_images || []).slice(0, OFFER_GALLERY_MAX).forEach((img) => push(getImageUrl(img.image_url || img.image_url_final)));
  (property.value?.floor_plans || []).slice(0, 2).forEach((img) => push(getImageUrl(img.image_url)));

  const project = property.value?.project;
  if (project?.image) push(getImageUrl(project.image));
  // Project photos used by Cover / Property Details / About Project / Amenities (same picker as the slides).
  [1, 2, 3, 4].forEach((slot) => push(projectImageUrlBySlot(slot)));

  return [...urls];
};

// Resize before decode. A full-size listing photo freezes a phone, so if the
// browser cannot shrink it first, that photo is skipped and the PDF still finishes.
const resizeImageForMobilePdf = (url, maxWidth = 640) => new Promise((resolve) => {
  if (!url) return resolve(null);
  let settled = false;
  const finish = (value) => {
    if (settled) return;
    settled = true;
    resolve(value);
  };
  const controller = new AbortController();
  const timer = setTimeout(() => {
    controller.abort();
    finish(null);
  }, 8000);

  (async () => {
    try {
      const response = await fetch(url, { mode: 'cors', signal: controller.signal });
      if (!response.ok) throw new Error('image request failed');
      const blob = await response.blob();
      if (settled) return;
      let bitmap;
      try {
        bitmap = await createImageBitmap(blob, { resizeWidth: maxWidth, resizeQuality: 'low' });
      } catch {
        if (blob.size > 1400000) throw new Error('image too large to decode');
        bitmap = await createImageBitmap(blob);
      }
      if (settled) {
        bitmap.close?.();
        return;
      }
      if (bitmap.width > maxWidth + 40) {
        bitmap.close?.();
        throw new Error('image was not resized');
      }
      const canvas = document.createElement('canvas');
      canvas.width = bitmap.width;
      canvas.height = Math.max(1, bitmap.height);
      canvas.getContext('2d').drawImage(bitmap, 0, 0);
      const data = canvas.toDataURL('image/jpeg', 0.62);
      canvas.width = 0;
      canvas.height = 0;
      bitmap.close?.();
      clearTimeout(timer);
      finish(data);
    } catch (error) {
      clearTimeout(timer);
      console.warn('Mobile offer image skipped', url, error?.message);
      finish(null);
    }
  })();
});

const preloadMobileOfferImages = async () => {
  const urls = [...collectOfferImageUrls().filter(Boolean), LastSlide_bg];
  for (let index = 0; index < urls.length; index += 1) {
    setMobileOfferBusyText(`Preparing image ${index + 1} of ${urls.length}`);
    if (!pdfImageCache[urls[index]]) {
      pdfImageCache[urls[index]] = await resizeImageForMobilePdf(urls[index]);
    }
    await new Promise((resolve) => setTimeout(resolve, 20));
  }
};

const preloadMobileHeroImages = async () => {
  const urls = collectOfferImageUrls();
  for (let index = 0; index < urls.length; index += 1) {
    setOfferProgress(`Preparing image ${index + 1} of ${urls.length}`);
    pdfImageCache[urls[index]] = await resizeImageToDataUrl(urls[index], 640, 0.58, 5000);
    await new Promise((resolve) => setTimeout(resolve, 0));
  }
};

const preloadSvgIcons = async () => {
  const features = property.value?.project?.features || [];
  if (!features.length) return;

  const urls = [...new Set(
    features.map(f => f?.img || f?.icon_url || f?.icon || null).filter(Boolean)
  )];

  console.log('Pre-loading icons:', urls);

  await Promise.all(urls.map(async (url) => {
    if (svgIconCache[url] !== undefined) return;
    svgIconCache[url] = await imgUrlToPng(url, 80);
    console.log('Icon', url, svgIconCache[url] ? '✅' : '❌');
  }));
};
// دالة لتحويل SVG URL إلى Base64 PNG
const convertSvgToPng = async (svgUrl) => {
  return new Promise((resolve, reject) => {
    let settled = false;
    const timer = setTimeout(() => {
      if (settled) return;
      settled = true;
      reject(new Error(`SVG load timed out: ${svgUrl}`));
    }, 6000);
    const img = new Image();
    img.crossOrigin = "Anonymous";
    
    img.onload = () => {
      if (settled) return;
      settled = true;
      clearTimeout(timer);
      const canvas = document.createElement('canvas');
      const ctx = canvas.getContext('2d');
      
      canvas.width = img.width || 100;
      canvas.height = img.height || 100;
      
      ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
      
      const pngDataUrl = canvas.toDataURL('image/png');
      resolve(pngDataUrl);
    };
    
    img.onerror = () => {
      if (settled) return;
      settled = true;
      clearTimeout(timer);
      console.error('Failed to load SVG:', svgUrl);
      reject(new Error(`Failed to load SVG: ${svgUrl}`));
    };
    
    img.src = svgUrl;
  });
};

// تعديل دالة preloadFeatureImages لتحويل SVG إلى PNG
const preloadFeatureImages = async () => {
  const project = property.value?.project;
  const features = Array.isArray(project?.features) ? project.features : [];
  
  const conversionPromises = features
    .filter(f => f?.img || f?.icon)
    .map(async (feature) => {
      const imageUrl = feature.img || feature.icon;
      if (imageUrl && imageUrl.toLowerCase().endsWith('.svg')) {
        try {
          // تحويل SVG إلى PNG Base64
          const pngBase64 = await convertSvgToPng(getImageUrl(imageUrl));
          // تخزين الصورة المحولة في ميزة مؤقتة
          feature.convertedImage = pngBase64;
          console.log('✅ SVG converted to PNG for:', feature.name);
        } catch (error) {
          console.error('Failed to convert SVG:', error);
          feature.convertedImage = null;
        }
      }
    });
  
  await Promise.all(conversionPromises);
  console.log('✅ All feature images preloaded and converted');
};

const setOfferProgress = (text) => {
  try { Swal.update({ text }); } catch { /* the loading dialog may already be closing */ }
};

const isMobileOfferDevice = () => (
  /iPhone|iPad|iPod|Android/i.test(navigator.userAgent)
  || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)
  || window.matchMedia('(pointer: coarse) and (max-width: 900px)').matches
);

const isIosOfferDevice = () => (
  /iPhone|iPad|iPod/i.test(navigator.userAgent)
  || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)
);

const escapeOfferHtml = (value) => String(value ?? '')
  .replace(/&/g, '&amp;')
  .replace(/</g, '&lt;')
  .replace(/>/g, '&gt;')
  .replace(/"/g, '&quot;');

const mobileOfferImage = (value) => {
  if (!value || value === PDF_BLANK_IMG || value === 'placeholder.png') return null;
  if (typeof value !== 'string') return null;
  if (value.startsWith('data:image/gif')) return null;
  if (value.startsWith('data:image')) return value;
  const cached = pdfImageCache[value];
  if (typeof cached === 'string' && cached.startsWith('data:image') && !cached.startsWith('data:image/gif')) return cached;
  return null;
};

const tryAddOfferImage = (pdf, dataUrl, x, y, w, h) => {
  if (!dataUrl) return;
  try {
    const format = dataUrl.includes('image/png') ? 'PNG' : 'JPEG';
    pdf.addImage(dataUrl, format, x, y, w, h, undefined, 'FAST');
  } catch (error) {
    console.warn('Offer image skipped', error?.message);
  }
};

// Header logo in a jsPDF page. OIA fills the legacy box; Luxvant keeps its real shape,
// same size on every page, right-aligned and vertically centred in that box.
const addOfferLogo = (pdf, dataUrl, x, y, w, h) => {
  if (!dataUrl) return;
  if (!offerBrand.isLuxvant) {
    tryAddOfferImage(pdf, dataUrl, x, y, w, h);
    return;
  }
  const lw = LUX_OFFER_LOGO_W_MM;
  const lh = lw / LUX_OFFER_LOGO_RATIO;
  tryAddOfferImage(pdf, dataUrl, x + w - lw, y + (h - lh) / 2, lw, lh);
};

/** Logo → PNG data URL keeping its aspect ratio (imgUrlToPng squares it). */
const logoUrlToPng = (url, width = 480) => new Promise((resolve) => {
  const timer = setTimeout(() => resolve(null), 6000);
  const img = new Image();
  img.crossOrigin = 'anonymous';
  img.onload = () => {
    clearTimeout(timer);
    try {
      const ratio = (img.naturalHeight || 1) / (img.naturalWidth || 1);
      const canvas = document.createElement('canvas');
      canvas.width = width;
      canvas.height = Math.max(1, Math.round(width * ratio));
      canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
      resolve(canvas.toDataURL('image/png'));
    } catch {
      resolve(null);
    }
  };
  img.onerror = () => { clearTimeout(timer); resolve(null); };
  img.src = url;
});

const drawOfferFooter = (pdf) => {
  const footerTop = 137;
  const footerH = 11;
  pdf.setFillColor(11, 7, 54);
  pdf.rect(0, footerTop, 210, footerH, 'F');
  pdf.setFillColor(200, 157, 110); // #C89D6E
  pdf.rect(0, footerTop, 210, 0.55, 'F'); // gold line above footer content
  pdf.rect(8, footerTop + 3.2, 0.65, 4.6, 'F');
  pdf.setFont('helvetica', 'normal');
  pdf.setFontSize(8);
  pdf.setTextColor(255, 255, 255);
  pdf.text(offerCompanyName, 11.5, footerTop + footerH / 2, { baseline: 'middle' });
  pdf.text('Powered by Altcrm', 202, footerTop + footerH / 2, { align: 'right', baseline: 'middle' });
};

const darkenOfferImage = (dataUrl, amount) => new Promise((resolve) => {
  if (!dataUrl || amount <= 0) return resolve(dataUrl);
  let settled = false;
  const finish = (value) => {
    if (settled) return;
    settled = true;
    resolve(value);
  };
  const timer = setTimeout(() => finish(dataUrl), 2000);
  const img = new Image();
  img.onload = () => {
    clearTimeout(timer);
    try {
      const canvas = document.createElement('canvas');
      canvas.width = Math.max(1, Math.min(img.naturalWidth || 640, 720));
      canvas.height = Math.max(1, Math.min(img.naturalHeight || 480, 520));
      const ctx = canvas.getContext('2d');
      ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
      ctx.fillStyle = `rgba(0,0,0,${amount})`;
      ctx.fillRect(0, 0, canvas.width, canvas.height);
      const out = canvas.toDataURL('image/jpeg', 0.66);
      canvas.width = 0;
      canvas.height = 0;
      finish(out);
    } catch {
      finish(dataUrl);
    }
  };
  img.onerror = () => {
    clearTimeout(timer);
    finish(dataUrl);
  };
  img.src = dataUrl;
});

const snapshotDisplayedImage = (url) => {
  if (!url || typeof url !== 'string' || url.startsWith('data:image/gif')) return null;
  if (url.startsWith('data:image/')) return url;
  let targetPath = url;
  try { targetPath = new URL(url, location.origin).pathname; } catch { /* keep the raw value */ }
  const img = [...document.querySelectorAll('img')].find((el) => {
    if (!el.complete || !el.naturalWidth || el.naturalWidth > 1000 || el.naturalHeight > 1000) return false;
    const src = el.currentSrc || el.src || '';
    if (!src) return false;
    try {
      return new URL(src, location.origin).pathname === targetPath;
    } catch {
      return src === url;
    }
  });
  if (!img) return null;
  try {
    const scale = Math.min(1, 640 / img.naturalWidth);
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(img.naturalWidth * scale));
    canvas.height = Math.max(1, Math.round(img.naturalHeight * scale));
    canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
    const data = canvas.toDataURL('image/jpeg', 0.6);
    canvas.width = 0;
    canvas.height = 0;
    return data;
  } catch {
    return null;
  }
};

const mobilePdfImage = (value) => {
  if (!value || typeof value !== 'string' || value.startsWith('data:image/gif')) return null;
  if (value.startsWith('data:image/')) return value;
  const cached = pdfImageCache[value];
  if (typeof cached === 'string' && cached.startsWith('data:image/') && !cached.startsWith('data:image/gif')) return cached;
  return null;
};

const darkenOfferJpeg = (dataUrl, amount) => new Promise((resolve) => {
  if (!dataUrl || amount <= 0) return resolve(dataUrl);
  const img = new Image();
  const timer = setTimeout(() => resolve(dataUrl), 1500);
  img.onload = () => {
    clearTimeout(timer);
    try {
      const canvas = document.createElement('canvas');
      canvas.width = img.naturalWidth || 1;
      canvas.height = img.naturalHeight || 1;
      const ctx = canvas.getContext('2d');
      ctx.drawImage(img, 0, 0);
      ctx.fillStyle = `rgba(0,0,0,${amount})`;
      ctx.fillRect(0, 0, canvas.width, canvas.height);
      const out = canvas.toDataURL('image/jpeg', 0.64);
      canvas.width = 0;
      canvas.height = 0;
      resolve(out);
    } catch {
      resolve(dataUrl);
    }
  };
  img.onerror = () => {
    clearTimeout(timer);
    resolve(dataUrl);
  };
  img.src = dataUrl;
});

const paintOfferPhoto = (pdf, dataUrl) => {
  pdf.setFillColor(1, 6, 45);
  pdf.rect(0, 0, 210, 148, 'F');
  tryAddOfferImage(pdf, dataUrl, 0, 0, 210, 133);
};

const offerCoverFields = () => {
  const propertyTypeName = property.value?.property_type?.name || '';
  const bedrooms = property.value?.number_of_bedrooms;
  const isPlot = hidesBedsBaths(propertyTypeName); // plot / land / office: no bedrooms in subtitle
  const typeWithoutApartment = propertyTypeName.replace(/\bapartments?\b/ig, '').replace(/\s+/g, ' ').trim();
  let subtitle = typeWithoutApartment;
  if (!isPlot && bedrooms === 0) subtitle = 'Studio';
  else if (!isPlot && bedrooms) subtitle = `${bedrooms} Bedroom${Number(bedrooms) === 1 ? '' : 's'}${typeWithoutApartment ? ` ${typeWithoutApartment}` : ''}`;
  const rawLocation = property.value?.area?.area_title || property.value?.area?.title || 'Abu Dhabi, UAE';
  const location = [...new Set(String(rawLocation).split(',').map((part) => part.trim()).filter(Boolean))].join(', ') || 'Abu Dhabi, UAE';
  const priceText = `AED ${formatPrice(property.value?.price) || ''}`;
  const listingStatus = property.value?.listing_status || 'Sale';
  const project = property.value?.project;
  return {
    subtitle,
    location,
    priceText,
    projectTitle: project?.title || project?.name || property.value?.title || 'Property',
    badge: `FOR ${String(listingStatus).replace(/^for\s+/i, '').toUpperCase()}`,
    background: mobilePdfImage(listingImageUrlBySlot(1)),
  };
};

const drawMobileCover = async (pdf, logo) => {
  // Same Figma cover as createSlide1: white left panel + photo right + navy footer.
  const fields = offerCoverFields();
  coverBadgeLabel = '';
  const gold = [200, 157, 110]; // #C89D6E
  const navy = [11, 7, 54];
  pdf.setFillColor(255, 255, 255);
  pdf.rect(0, 0, 210, 148, 'F');
  const photo = fields.background;
  if (photo) {
    const cropped = await cropOfferImageToBox(photo, 109, 133);
    tryAddOfferImage(pdf, cropped, 101, 0, 109, 133);
  } else {
    pdf.setFillColor(...navy);
    pdf.rect(101, 0, 109, 133, 'F');
  }
  if (logo) addOfferLogo(pdf, logo, 186, 6, 16, 11);

  pdf.setTextColor(...navy);
  pdf.setFont('helvetica', 'bold');
  pdf.setFontSize(9);
  pdf.text('PROPERTY OFFER', 12, 22, { charSpace: 0.6 });
  pdf.setFillColor(...gold);
  pdf.roundedRect(12, 24.2, 16, 0.85, 0.3, 0.3, 'F');

  pdf.setFontSize(8);
  const badgeW = Math.max(28, (typeof pdf.getTextWidth === 'function' ? pdf.getTextWidth(fields.badge) : fields.badge.length * 2) + 8);
  pdf.roundedRect(12, 30, badgeW, 7.2, 1.4, 1.4, 'F');
  pdf.setTextColor(255, 255, 255);
  pdf.text(fields.badge, 12 + badgeW / 2, 30 + 7.2 / 2, { align: 'center', baseline: 'middle' });

  pdf.setTextColor(...navy);
  pdf.setFontSize(18);
  const titleLines = pdf.splitTextToSize(String(fields.projectTitle).toUpperCase(), 80).slice(0, 2);
  pdf.text(titleLines, 12, 54);
  const afterTitleY = 54 + (titleLines.length - 1) * 7 + 8;
  pdf.setFontSize(11);
  pdf.setTextColor(31, 41, 55);
  pdf.text(pdf.splitTextToSize(fields.subtitle || '', 80).slice(0, 1), 12, afterTitleY);
  pdf.setFont('helvetica', 'normal');
  pdf.setFontSize(9);
  pdf.setTextColor(156, 163, 175);
  pdf.text(pdf.splitTextToSize(fields.location, 80).slice(0, 1), 12, afterTitleY + 7);
  pdf.setFillColor(232, 214, 190); // soft gold divider
  pdf.rect(12, afterTitleY + 12, 78, 0.35, 'F');
  pdf.setFont('helvetica', 'bold');
  pdf.setFontSize(8);
  pdf.setTextColor(...navy);
  pdf.text('PRICE', 12, afterTitleY + 20, { charSpace: 0.5 });
  pdf.setFontSize(16);
  pdf.text(fields.priceText, 12, afterTitleY + 28);
  drawOfferFooter(pdf);
};

/**
 * Mobile offer: Property Details page drawn with jsPDF in the same layout as the desktop
 * slide (createSlide2) — photo header, stats row, completion bar, features, text footer.
 * Measurements mirror the HTML version (mm on a 210×148 page; 1mm ≈ 2.835pt).
 */
const MM_TO_PT = 2.835;
const hexRgb = (hex) => {
  const h = String(hex).replace('#', '');
  return [0, 2, 4].map((i) => parseInt(h.slice(i, i + 2), 16));
};

const drawMobileDetails = async (pdf, logo) => {
  const p = property.value || {};
  const navy = hexRgb(OFFER_NAVY);
  const purple = hexRgb(OFFER_PURPLE);
  const grey = hexRgb('#64748b');
  const left = 9;
  const right = 201;

  // Text helper: size in mm (like the HTML slide), optional letter spacing / max width.
  const text = (str, x, y, { size, bold = false, color = navy, spacing = 0, align = 'left', maxWidth = 0 } = {}) => {
    let pt = size * MM_TO_PT;
    pdf.setFont('helvetica', bold ? 'bold' : 'normal');
    pdf.setFontSize(pt);
    const s = String(str ?? '');
    const width = () => pdf.getTextWidth(s) + spacing * Math.max(0, s.length - 1);
    if (maxWidth) {
      while (width() > maxWidth && pt > 4) { pt -= 0.5; pdf.setFontSize(pt); }
    }
    const w = width();
    const startX = align === 'center' ? x - w / 2 : (align === 'right' ? x - w : x);
    pdf.setTextColor(...color);
    pdf.text(s, startX, y, spacing ? { charSpace: spacing } : undefined);
    return w;
  };
  // Baseline that vertically centres capitals of a `size`mm font on centreY.
  const capBaseline = (centreY, size) => centreY + (size * 0.716) / 2;
  const icon = async (uri, x, y, size) => {
    const png = await offerIconPng(uri);
    if (png) tryAddOfferImage(pdf, png, x, y, size, size);
  };

  // ---- Photo header (listing photo 2, else 1) ----
  pdf.setFillColor(255, 255, 255);
  pdf.rect(0, 0, 210, 148, 'F');
  pdf.setFillColor(...navy);
  pdf.rect(0, 0, 210, 63, 'F');
  const photo = mobilePdfImage(getListingImageBySlot(2));
  if (photo) {
    const cropped = await cropOfferImageToBox(photo, 210, 63);
    tryAddOfferImage(pdf, await darkenOfferJpeg(cropped, 0.42), 0, 0, 210, 63);
  }
  if (logo) addOfferLogo(pdf, logo, 183, 7, 18, 12);
  pdf.setDrawColor(255, 255, 255);
  pdf.setLineWidth(0.4);
  pdf.line(left, 8.6, left + 6, 8.6);
  text('PROPERTY OFFER', left + 8.5, capBaseline(8.6, 2.4), { size: 2.4, bold: true, color: [255, 255, 255], spacing: 0.25 });
  text('PROPERTY', left, capBaseline(23.9, 9), { size: 9, bold: true, color: [255, 255, 255] });
  text('DETAILS', left, capBaseline(34, 9), { size: 9, bold: true, color: [255, 255, 255] });

  // ---- Stats row ----
  const noBedsBaths = hidesBedsBaths(p.property_type);
  const stats = [
    ...(noBedsBaths ? [] : [
      ['Bedrooms', p.number_of_bedrooms === 0 ? 'Studio' : String(p.number_of_bedrooms ?? 'N/A'), offerCardIcons.bed || offerIconUri(OFFER_ICON_PATHS.bed)],
      ['Bathrooms', String(p.number_of_bathrooms ?? 'N/A'), offerCardIcons.bath || offerIconUri(OFFER_ICON_PATHS.shower)],
    ]),
    ['Area Size', p.size_sqft ? `${p.size_sqft} SQFT` : 'N/A', offerCardIcons.area || offerIconUri(OFFER_ICON_PATHS.area)],
    ...(plotSizeLabel.value ? [['Plot Size', plotSizeLabel.value.replace('Sq Ft', 'SQFT'), offerIconUri(OFFER_ICON_PATHS.plot)]] : []),
  ];
  const rowTop = 72;
  const rowH = 13;
  const rowMid = rowTop + rowH / 2;
  const dividerSpace = 10.3; // 5mm margin each side + 0.3mm line
  const unit = (right - left - dividerSpace * stats.length) / (1.4 + stats.length);
  const labelY = capBaseline(rowTop + 2.55, 2.3);
  const valueY = capBaseline(rowTop + 8.6, 5);

  // Property type: tile + label/value, left aligned.
  pdf.setFillColor(...hexRgb('#f3f0f8'));
  pdf.roundedRect(left, rowTop, 13, 13, 3, 3, 'F');
  await icon(offerIconUri(OFFER_ICON_PATHS.building, { color: OFFER_NAVY }), left + 3.25, rowTop + 3.25, 6.5);
  const typeX = left + 17;
  text('PROPERTY TYPE', typeX, labelY, { size: 2.3, color: grey, spacing: 0.15 });
  text(p.property_type?.name || 'N/A', typeX, valueY, { size: 5, bold: true, maxWidth: 1.4 * unit - 17 });

  let colX = left + 1.4 * unit;
  pdf.setDrawColor(...hexRgb('#e5e7eb'));
  pdf.setLineWidth(0.3);
  for (const [title, val, iconUri] of stats) {
    pdf.line(colX + 5, rowTop, colX + 5, rowTop + rowH);
    const x0 = colX + dividerSpace;
    const centre = x0 + unit / 2;
    text(title.toUpperCase(), centre, labelY, { size: 2.3, color: grey, spacing: 0.15, align: 'center' });
    // Value + icon centred together.
    pdf.setFont('helvetica', 'bold');
    pdf.setFontSize(5 * MM_TO_PT);
    const vw = Math.min(pdf.getTextWidth(val), unit - 8);
    const groupW = vw + 2.5 + 5;
    const vx = centre - groupW / 2;
    text(val, vx, valueY, { size: 5, bold: true, maxWidth: unit - 8 });
    await icon(iconUri, vx + vw + 2.5, rowTop + 8.6 - 2.5, 5);
    colX = x0 + unit;
  }

  // ---- Completion status bar ----
  const status = p.completion_status || 'Under Construction';
  const statusIcon = /complet|ready/i.test(status) ? OFFER_ICON_PATHS.check : OFFER_ICON_PATHS.hardHat;
  const barTop = rowTop + rowH + 7;
  const barH = 16;
  const barMid = barTop + barH / 2;
  pdf.setFillColor(...hexRgb('#f6f3fa'));
  pdf.roundedRect(left, barTop, right - left, barH, 3, 3, 'F');
  pdf.setFillColor(...purple);
  pdf.circle(left + 4 + 4.5, barMid, 4.5, 'F');
  await icon(offerIconUri(statusIcon, { color: '#ffffff' }), left + 4 + 4.5 - 2.1, barMid - 2.1, 4.2);
  text('COMPLETION STATUS', left + 4 + 9 + 4, capBaseline(barMid, 2.6), { size: 2.6, color: hexRgb('#475569'), spacing: 0.15 });
  pdf.setFont('helvetica', 'bold');
  pdf.setFontSize(2.9 * MM_TO_PT);
  const statusW = pdf.getTextWidth(status);
  const pillH = 8.6;
  const pillW = 5.5 * 2 + 3.8 + 2 + statusW;
  const pillX = right - 3.5 - pillW;
  pdf.setFillColor(...purple);
  pdf.roundedRect(pillX, barMid - pillH / 2, pillW, pillH, pillH / 2, pillH / 2, 'F');
  await icon(offerIconUri(statusIcon, { color: '#ffffff' }), pillX + 5.5, barMid - 1.9, 3.8);
  text(status, pillX + 5.5 + 3.8 + 2, capBaseline(barMid, 2.9), { size: 2.9, bold: true, color: [255, 255, 255] });

  // ---- Features row ----
  const features = (additionalFeaturesList.value || []).slice(0, 6);
  if (features.length) {
    const fTop = barTop + barH + 7;
    const fH = 12;
    pdf.setFont('helvetica', 'normal');
    pdf.setFontSize(2.3 * MM_TO_PT);
    const featLabelW = pdf.getTextWidth('FEATURES') + 0.15 * 7;
    const starCentre = left + featLabelW / 2;
    await icon(offerIconUri(OFFER_ICON_PATHS.star, { color: OFFER_PURPLE, fill: OFFER_PURPLE }), starCentre - 2.5, fTop + 1.3, 5);
    text('FEATURES', starCentre, capBaseline(fTop + 9.3, 2.3), { size: 2.3, color: grey, spacing: 0.15, align: 'center' });
    const fx0 = left + featLabelW + 6;
    const colW = (right - fx0) / features.length;
    pdf.setDrawColor(...hexRgb('#e5e7eb'));
    pdf.setLineWidth(0.3);
    for (let i = 0; i < features.length; i += 1) {
      const cx = fx0 + i * colW;
      pdf.line(cx, fTop, cx, fTop + fH);
      const centre = cx + colW / 2;
      await icon(offerIconUri(offerFeatureIcon(features[i]), { color: OFFER_NAVY }), centre - 3, fTop + 0.5, 6);
      text(features[i], centre, capBaseline(fTop + 9.6, 2.7), { size: 2.7, align: 'center', maxWidth: colW - 3 });
    }
  }

  drawOfferFooter(pdf);
};

const drawMobileFloor = (pdf, logo) => {
  pdf.setFillColor(255, 255, 255);
  pdf.rect(0, 0, 210, 148, 'F');
  pdf.setFont('helvetica', 'bold');
  pdf.setFontSize(18);
  pdf.setTextColor(11, 7, 54);
  pdf.text('FLOOR PLAN', 14, 16);
  if (logo) addOfferLogo(pdf, logo, 184, 6, 18, 12);
  const plans = (property.value?.floor_plans || []).slice(0, 2).map((plan) => mobilePdfImage(getImageUrl(plan.image_url))).filter(Boolean);
  if (plans.length === 1) tryAddOfferImage(pdf, plans[0], 30, 24, 150, 100);
  plans.forEach((plan, index) => {
    if (plans.length < 2) return;
    tryAddOfferImage(pdf, plan, 12 + index * 96, 24, 90, 100);
  });
  drawOfferFooter(pdf);
};

/**
 * Center-crop an image data URL to the w:h box ratio (like CSS background-size: cover),
 * so photos aren't stretched when drawn into a fixed box. Falls back to the original.
 */
const cropOfferImageToBox = (dataUrl, w, h) => new Promise((resolve) => {
  if (!dataUrl) return resolve(dataUrl);
  const timer = setTimeout(() => resolve(dataUrl), 3000);
  const img = new Image();
  img.onload = () => {
    clearTimeout(timer);
    try {
      const target = w / h;
      const srcW = img.naturalWidth || img.width;
      const srcH = img.naturalHeight || img.height;
      let cw = srcW;
      let ch = srcH;
      if (srcW / srcH > target) cw = Math.round(srcH * target);
      else ch = Math.round(srcW / target);
      const canvas = document.createElement('canvas');
      canvas.width = cw;
      canvas.height = ch;
      canvas.getContext('2d').drawImage(img, (srcW - cw) / 2, (srcH - ch) / 2, cw, ch, 0, 0, cw, ch);
      const out = canvas.toDataURL('image/jpeg', 0.85);
      canvas.width = 0;
      canvas.height = 0;
      resolve(out);
    } catch {
      resolve(dataUrl);
    }
  };
  img.onerror = () => {
    clearTimeout(timer);
    resolve(dataUrl);
  };
  img.src = dataUrl;
});

const drawMobileGallery = async (pdf, images, logo) => {
  pdf.setFillColor(255, 255, 255);
  pdf.rect(0, 0, 210, 148, 'F');
  // 2 photos side by side (50/50) in a 202mm-wide area with a 3mm gap; a lone photo fills it.
  const gap = 3;
  const areaW = 202;
  const boxW = images.length > 1 ? (areaW - gap) / 2 : areaW;
  const boxH = 122;
  for (let index = 0; index < images.length; index += 1) {
    const raw = mobilePdfImage(getImageUrl(images[index].image_url));
    const data = await cropOfferImageToBox(raw, boxW, boxH);
    tryAddOfferImage(pdf, data, 4 + index * (boxW + gap), 6, boxW, boxH);
  }
  if (logo) addOfferLogo(pdf, logo, 184, 8, 16, 11);
  drawOfferFooter(pdf);
};

const drawMobileAbout = (pdf, logo) => {
  const project = property.value?.project || {};
  pdf.setFillColor(255, 255, 255);
  pdf.rect(0, 0, 210, 148, 'F');
  const photo = mobilePdfImage(getProjectImageBySlot(1));
  if (photo) tryAddOfferImage(pdf, photo, 108, 0, 102, 133);
  else {
    pdf.setFillColor(1, 6, 45);
    pdf.rect(108, 0, 102, 133, 'F');
  }
  if (logo) addOfferLogo(pdf, logo, 184, 6, 16, 11);
  pdf.setFont('helvetica', 'bold');
  pdf.setFontSize(16);
  pdf.setTextColor(1, 6, 44);
  pdf.text('ABOUT THE PROJECT', 10, 16);
  pdf.setFontSize(12);
  pdf.text(pdf.splitTextToSize(String(project.title || project.name || ''), 90).slice(0, 2), 10, 28);
  pdf.setFont('helvetica', 'normal');
  pdf.setFontSize(9);
  pdf.setTextColor(63, 63, 70);
  const about = limitText(String(project.about || '').replace(/\s+/g, ' ').trim(), 700);
  pdf.text(pdf.splitTextToSize(about, 90).slice(0, 16), 10, 42);
  drawOfferFooter(pdf);
};

const drawMobileAmenities = (pdf, logo) => {
  pdf.setFillColor(255, 255, 255);
  pdf.rect(0, 0, 210, 148, 'F');
  const photo = mobilePdfImage(getProjectImageBySlot(2));
  if (photo) tryAddOfferImage(pdf, photo, 105, 0, 105, 133);
  else {
    pdf.setFillColor(1, 6, 45);
    pdf.rect(105, 0, 105, 133, 'F');
  }
  if (logo) addOfferLogo(pdf, logo, 184, 6, 16, 11);
  pdf.setFont('helvetica', 'bold');
  pdf.setFontSize(16);
  pdf.setTextColor(1, 6, 44);
  pdf.text('AMENITIES &', 10, 16);
  pdf.text('FEATURES', 10, 24);
  drawOfferFooter(pdf);
};

const drawMobileThanks = async (pdf, currentUser) => {
  const photo = await darkenOfferJpeg(mobilePdfImage(LastSlide_bg), 0.62);
  pdf.setFillColor(1, 6, 44);
  pdf.rect(0, 0, 210, 148, 'F');
  tryAddOfferImage(pdf, photo, 0, 0, 210, 148);
  pdf.setFont('helvetica', 'bold');
  pdf.setFontSize(28);
  pdf.setTextColor(255, 255, 255);
  pdf.text('THANK YOU', 105, 58, { align: 'center' });
  pdf.setFontSize(8);
  pdf.setTextColor(220, 220, 220);
  pdf.text('Contact', 150, 112);
  pdf.setFontSize(14);
  pdf.setTextColor(255, 255, 255);
  pdf.text(String(currentUser?.name || ''), 150, 120);
  pdf.setFont('helvetica', 'normal');
  pdf.setFontSize(11);
  const phone = String(currentUser?.phone || '').trim();
  const tel = phone.replace(/[^\d+]/g, '');
  const phoneY = 128;
  const phoneX = 150;
  if (phone) {
    const iconUri = offerIconUri(OFFER_ICON_PATHS.phone, { color: OFFER_GOLD, sizeAttr: '48' });
    const iconPng = await offerIconPng(iconUri, 96);
    if (iconPng) tryAddOfferImage(pdf, iconPng, phoneX, phoneY - 3.2, 4, 4);
    pdf.setTextColor(255, 255, 255);
    pdf.text(phone, phoneX + 5.5, phoneY);
    try {
      pdf.link(phoneX - 1, phoneY - 5, Math.max(pdf.getTextWidth(phone) + 8, 40), 10, { url: `tel:${tel}` });
    } catch {
      // ignore link failures on older pdf engines
    }
  }
  drawOfferFooter(pdf);
};

const rememberAmenitiesModel = () => {
  const features = Array.isArray(property.value?.project?.features)
    ? property.value.project.features
      .map((feature) => ({
        name: feature?.name || feature?.title || feature,
        image: feature?.img || feature?.icon || null,
      }))
      .filter((feature) => feature.name)
    : [];
  if (!features.length) {
    amenitiesSlideModel = null;
    return false;
  }
  amenitiesSlideModel = {
    items: features.map((feature) => ({
      name: feature.name,
      imageUrl: feature.image ? getImageUrl(feature.image) : null,
    })),
  };
  return true;
};

// jspdf + html2pdf are ~720 KB; load them on the first offer, not with the listing page.
let offerPdfLibs = null;
const loadOfferPdfLibs = () => {
  offerPdfLibs ||= Promise.all([import('jspdf'), import('html2pdf.js')])
    .then(([jspdf, html2pdfModule]) => ({ jsPDF: jspdf.default, html2pdf: html2pdfModule.default }))
    .catch((error) => {
      offerPdfLibs = null; // let the next click retry
      throw error;
    });
  return offerPdfLibs;
};

// html2canvas walks every style in JavaScript and stalls on a phone. Draw the
// same pages with jsPDF instead so generation stays on a small canvas.
const buildMobileOfferPdf = async (currentUser) => {
  const { jsPDF } = await loadOfferPdfLibs();
  const pdf = new jsPDF({ unit: 'mm', format: [210, 148], orientation: 'landscape' });
  const logo = offerBrand.isLuxvant ? await logoUrlToPng(OiaLogo) : await imgUrlToPng(OiaLogo, 160);
  const paymentHtml = createPaymentDetailsSlide();
  const paymentPageCount = paymentSlideModel?.pages?.length || (paymentHtml ? 1 : 0);
  const hasFloor = Array.isArray(property.value?.floor_plans) && property.value.floor_plans.length > 0;
  const hasProject = Boolean(property.value?.project?.id);
  const hasAmenities = rememberAmenitiesModel();
  const gallery = (property.value?.gallery_images || []).slice(0, OFFER_GALLERY_MAX);
  const galleryChunks = [];
  for (let index = 0; index < gallery.length; index += OFFER_GALLERY_PER_SLIDE) galleryChunks.push(gallery.slice(index, index + OFFER_GALLERY_PER_SLIDE));

  const pages = ['cover', 'details'];
  if (paymentPageCount >= 1) pages.push('payment');
  if (paymentPageCount >= 2) pages.push('payment-2');
  if (hasFloor) pages.push('floor');
  galleryChunks.forEach((chunk) => pages.push({ type: 'gallery', images: chunk }));
  if (hasProject) pages.push('about');
  if (hasAmenities) pages.push('amenities');
  pages.push('thanks');

  const container = document.createElement('div');
  for (let index = 0; index < pages.length; index += 1) {
    if (index > 0) pdf.addPage([210, 148], 'landscape');
    const page = pages[index];
    const kind = typeof page === 'string' ? page : page.type;
    const marker = document.createElement('div');
    if (kind === 'cover') marker.id = 'cover-slide';
    if (kind === 'payment') marker.id = 'payment-details-slide';
    if (kind === 'payment-2') marker.id = 'payment-details-slide-2';
    if (kind === 'amenities') marker.id = 'amenities-features-slide';
    container.appendChild(marker);

    if (kind === 'cover') await drawMobileCover(pdf, logo);
    else if (kind === 'details') await drawMobileDetails(pdf, logo);
    else if (kind === 'floor') drawMobileFloor(pdf, logo);
    else if (kind === 'gallery') await drawMobileGallery(pdf, page.images, logo);
    else if (kind === 'about') drawMobileAbout(pdf, logo);
    else if (kind === 'amenities') drawMobileAmenities(pdf, logo);
    else if (kind === 'thanks') await drawMobileThanks(pdf, currentUser);
    await new Promise((resolve) => setTimeout(resolve, 0));
  }

  setMobileOfferBusyText('Finishing the PDF…');
  await paintPaymentDetailsPage(pdf, container);
  await paintAmenitiesPage(pdf, container);
  return pdf;
};

// "Offer ready": the loader's businessman gives a thumbs up, briefcase in hand.
const OFFER_READY_STYLE_ID = 'offer-ready-styles-v1';
const ensureOfferReadyStyles = () => {
  if (document.getElementById(OFFER_READY_STYLE_ID)) return;
  const style = document.createElement('style');
  style.id = OFFER_READY_STYLE_ID;
  style.textContent = `
    .or-art { display: block; width: 132px; height: 112px; margin: 0 auto 6px; overflow: visible; }
    .or-man { transform-box: view-box; transform-origin: 60px 104px; animation: orIn .5s cubic-bezier(.3,1.4,.5,1) both; }
    .or-thumb { transform-box: view-box; transform-origin: 46px 42px; animation: orThumb 1.8s ease-in-out .5s infinite; }
    .or-spark { transform-box: fill-box; transform-origin: center; animation: orSpark 1.8s ease-in-out infinite; }
    .or-spark--2 { animation-delay: .6s; }
    .or-spark--3 { animation-delay: 1.2s; }
    .or-title { margin: 0 0 4px; font-size: 19px; font-weight: 800; color: #0B0736; text-align: center; }
    .or-meta { margin: 0 0 16px; font-size: 13.5px; color: #64748b; text-align: center; line-height: 1.5; }
    .or-meta b { color: #334155; }
    @keyframes orIn { from { transform: translateY(14px) scale(.85); opacity: 0; } to { transform: none; opacity: 1; } }
    @keyframes orThumb { 0%, 60%, 100% { transform: rotate(0); } 20% { transform: rotate(-12deg); } 40% { transform: rotate(4deg); } }
    @keyframes orSpark { 0%, 100% { transform: scale(.4); opacity: 0; } 50% { transform: scale(1); opacity: 1; } }
    @media (prefers-reduced-motion: reduce) { .or-man, .or-thumb, .or-spark { animation: none; } .or-spark { opacity: 1; } }
  `;
  document.head.appendChild(style);
};

const OFFER_READY_ART = `
  <svg class="or-art" viewBox="0 0 120 104" aria-hidden="true">
    <ellipse cx="60" cy="100" rx="30" ry="3.6" fill="rgba(15,23,42,.12)"/>
    <path class="or-spark" d="M98 20l2 5 5 2-5 2-2 5-2-5-5-2 5-2z" fill="#d4a72c"/>
    <path class="or-spark or-spark--2" d="M22 30l1.4 3.4 3.4 1.4-3.4 1.4-1.4 3.4-1.4-3.4-3.4-1.4 3.4-1.4z" fill="#d4a72c"/>
    <path class="or-spark or-spark--3" d="M90 52l1.2 2.8 2.8 1.2-2.8 1.2-1.2 2.8-1.2-2.8-2.8-1.2 2.8-1.2z" fill="#733E87"/>
    <g class="or-man">
      <g transform="translate(24 2) scale(1.5)">
        <defs><linearGradient id="orSuit" x1="0" x2="1" y1="0" y2="0"><stop offset="0" stop-color="#2d3350"/><stop offset=".5" stop-color="#1f2335"/><stop offset="1" stop-color="#141726"/></linearGradient></defs>
        <path d="M14.2 40h4.3l.4 22h-4.3z" fill="#20243a"/><path d="M13.6 61.6h5.3v3.6h-6.6q-.6-3.6 1.3-3.6z" fill="#0c0c12"/>
        <path d="M20.4 40h4.3l-.4 22H20z" fill="#1b1e2e"/><path d="M20 61.6h5.3q1.9 0 1.3 3.6H20z" fill="#0c0c12"/>
        <path d="M27.6 19.4q2.6 1 3 4.6l.6 13.4h-3.2l-1.2-12z" fill="#1a1e30"/>
        <circle cx="29.7" cy="38.6" r="1.6" fill="#e8b98f"/>
        <path d="M27.8 39.6q2-3 4 0" stroke="#3a2210" stroke-width="1" fill="none"/>
        <rect x="24.6" y="39.6" width="10.4" height="8" rx="1.3" fill="#7a4521"/><rect x="24.6" y="39.6" width="10.4" height="2.4" rx="1" fill="#8d5329"/>
        <rect x="26.2" y="41.4" width="1.6" height="1.3" rx=".3" fill="#d4a72c"/><rect x="31.8" y="41.4" width="1.6" height="1.3" rx=".3" fill="#d4a72c"/>
        <path d="M11.4 19q0-5.6 8.6-5.6t8.6 5.6v22.4q-8.6 2-17.2 0z" fill="url(#orSuit)"/>
        <path d="M17.4 13.6 20 23.5l2.6-9.9z" fill="#fff"/>
        <path d="M19.2 16h1.6l.7 8.4-1.5 1.8-1.5-1.8z" fill="#733E87"/>
        <path d="M18.6 20.6h2.8" stroke="#d4a72c" stroke-width=".8"/>
        <path d="M17.4 13.6 20 23.5l-3.7-4.4 1.8-.8-2.8-2.2zM22.6 13.6 20 23.5l3.7-4.4-1.8-.8 2.8-2.2z" fill="#151827"/>
        <path d="M20 23.5v17.6" stroke="#151827" stroke-width=".5"/>
        <circle cx="20.9" cy="28.5" r=".55" fill="#3b405c"/><circle cx="20.9" cy="32.5" r=".55" fill="#3b405c"/>
        <path d="M18.4 12.2h3.2v2h-3.2z" fill="#e8b98f"/>
        <ellipse cx="15.5" cy="7.9" rx="1" ry="1.5" fill="#d9a57c"/><ellipse cx="24.5" cy="7.9" rx="1" ry="1.5" fill="#d9a57c"/>
        <ellipse cx="20" cy="7.4" rx="4.6" ry="5.4" fill="#e8b98f"/>
        <path d="M15.2 7.4q-.6-6.6 5-6.6 5.2 0 4.8 5.6-.8-2.4-2.6-3-1.4 1.6-7.2 4z" fill="#22160d"/>
        <path d="M16.6 5.6l2 .2M21.6 5.8l2-.3" stroke="#22160d" stroke-width=".7" stroke-linecap="round"/>
        <path d="M17.2 7.6q.5-.6 1 0M21.8 7.6q.5-.6 1 0" stroke="#1e1b2e" stroke-width=".7" fill="none" stroke-linecap="round"/>
        <path d="M17.4 9.8q2.6 2.2 5.2 0" stroke="#8a4a38" stroke-width=".8" fill="#fff" stroke-linecap="round"/>
      </g>
      <g class="or-thumb">
        <path d="M44 32q-6-2-8-10l-1-6 5-1.6 1.8 6q1.4 4 5.2 5.6z" fill="#262b42"/>
        <path d="M34.6 15.6l5.4-1.8" stroke="#f5f5f7" stroke-width="2" stroke-linecap="round"/>
        <rect x="32.4" y="6.4" width="8.6" height="8" rx="2.6" fill="#e8b98f"/>
        <path d="M35.4 6.8V1.6q0-1.6 1.5-1.6t1.5 1.6v5.2" fill="#e8b98f"/>
        <path d="M33.6 9.4h6M33.6 11.6h6" stroke="#c98f66" stroke-width=".7" stroke-linecap="round"/>
        <circle cx="40.6" cy="15.8" r=".9" fill="#d4a72c"/>
      </g>
    </g>
  </svg>`;

const MOBILE_OFFER_PANEL_ID = 'mobile-offer-panel';

const closeMobileOfferPanel = () => {
  document.getElementById(MOBILE_OFFER_PANEL_ID)?.remove();
};

const mobileOfferButtonStyle = (filled) => [
  'display:flex',
  'align-items:center',
  'justify-content:center',
  'width:100%',
  'height:48px',
  'margin:0',
  'padding:0 16px',
  'border-radius:12px',
  'box-sizing:border-box',
  'font-family:Montserrat,Arial,sans-serif',
  'font-size:16px',
  'font-weight:700',
  'line-height:1',
  'text-align:center',
  'appearance:none',
  '-webkit-appearance:none',
  filled
    ? 'border:0;background: var(--gradient-primary) !important;color: #ffffff !important;'
    : 'margin-top:10px;border:1px solid #d5dbe6;background:#fff;color:#0B0736;',
].join(';');

const renderMobileOfferPanel = (html) => {
  let root = document.getElementById(MOBILE_OFFER_PANEL_ID);
  if (!root) {
    root = document.createElement('div');
    root.id = MOBILE_OFFER_PANEL_ID;
    root.style.cssText = 'position:fixed;inset:0;z-index:2147483646;background:rgba(15,23,42,.55);display:flex;align-items:flex-end;justify-content:center;font-family:Montserrat,Arial,sans-serif;';
    document.body.appendChild(root);
  }
  root.innerHTML = `<div style="width:100%;max-width:520px;background:#fff;border-radius:18px 18px 0 0;padding:22px 18px calc(18px + env(safe-area-inset-bottom));box-sizing:border-box;">${html}</div>`;
  return root;
};

const showMobileOfferBusy = (text) => {
  ensureOfferLoadingStyles();
  renderMobileOfferPanel(`
    <div class="offer-loader" style="border-radius:14px;margin:-6px -2px 0;border:1px solid rgba(var(--color-primary-rgb), 0.12);">
      ${buildOfferLoaderScene('mobile-offer-status-text', text)}
    </div>
  `);
};

const setMobileOfferBusyText = (text) => {
  const node = document.getElementById('mobile-offer-status-text');
  if (node) node.textContent = text;
  else showMobileOfferBusy(text);
};

const showMobileOfferError = (message) => {
  const root = renderMobileOfferPanel(`
    <p style="margin:0 0 8px;font-size:18px;font-weight:700;color:#0B0736;">Could not create the offer</p>
    <p style="margin:0 0 16px;font-size:14px;color:#64748b;">${escapeOfferHtml(message)}</p>
    <button type="button" id="mobile-offer-close" style="${mobileOfferButtonStyle(true)}">Close</button>
  `);
  root.querySelector('#mobile-offer-close').onclick = () => closeMobileOfferPanel();
};

const showMobileOfferReady = ({ blob, filename, offerNumber, creatorName }) => {
  const blobUrl = URL.createObjectURL(blob);
  let pdfFile = null;
  try {
    pdfFile = new File([blob], filename, { type: 'application/pdf' });
  } catch {
    pdfFile = null;
  }
  let canShareFile = false;
  try {
    canShareFile = !!(pdfFile && navigator.canShare && navigator.canShare({ files: [pdfFile] }));
  } catch {
    canShareFile = false;
  }
  // iOS share sheet has "Save to Files"; Android's share sheet has no save option,
  // so Android saves straight to Downloads and gets a separate Share button.
  const isIos = isIosOfferDevice();
  const shareBtn = !isIos && canShareFile
    ? `<button type="button" id="mobile-offer-share" style="${mobileOfferButtonStyle(false)};margin-top:10px;">Share PDF</button>`
    : '';
  ensureOfferReadyStyles();
  const root = renderMobileOfferPanel(`
    ${OFFER_READY_ART}
    <p class="or-title">Your offer is ready!</p>
    <p class="or-meta">Offer <b>${escapeOfferHtml(offerNumber)}</b> · by ${escapeOfferHtml(creatorName || 'You')}</p>
    <button type="button" id="mobile-offer-download" style="${mobileOfferButtonStyle(true)}">Download PDF</button>
    ${shareBtn}
    <button type="button" id="mobile-offer-close" style="${mobileOfferButtonStyle(false)}">Close</button>
  `);
  const release = () => setTimeout(() => URL.revokeObjectURL(blobUrl), 120000);
  const saveFile = () => {
    const link = document.createElement('a');
    link.href = blobUrl;
    link.download = filename;
    link.target = '_blank';
    link.rel = 'noopener';
    document.body.appendChild(link);
    link.click();
    link.remove();
  };
  const openFile = () => {
    const link = document.createElement('a');
    link.href = blobUrl;
    link.target = '_blank';
    link.rel = 'noopener';
    document.body.appendChild(link);
    link.click();
    link.remove();
  };
  const shareFile = (onError) => {
    navigator.share({ files: [pdfFile], title: filename }).catch((err) => {
      if (err?.name === 'AbortError') return;
      onError();
    });
  };
  root.querySelector('#mobile-offer-close').onclick = () => {
    closeMobileOfferPanel();
    release();
  };
  root.querySelector('#mobile-offer-download').onclick = () => {
    if (isIos && canShareFile) {
      shareFile(openFile);
      return;
    }
    saveFile();
  };
  const shareNode = root.querySelector('#mobile-offer-share');
  if (shareNode) shareNode.onclick = () => shareFile(saveFile);
};

const usesMobileOfferFlow = () => Boolean(isMobileViewport.value) || isMobileOfferDevice();
 let offerDateLabel = '';

const generateMobileOffer = async () => {
  offerDateLabel = '';
  showMobileOfferBusy('Saving the offer…');
  const userData = localStorage.getItem('user');
  const currentUser = userData ? JSON.parse(userData) : null;
  const offerData = {
    generated_at: new Date().toISOString(),
    property_id: property.value.id,
    property_title: property.value.title || property.value.area?.area_title,
    client_name: 'Potential Client',
    generated_by: currentUser?.name,
    offer_details: {
      price: property.value.price,
      bedrooms: property.value.number_of_bedrooms,
      bathrooms: property.value.number_of_bathrooms,
      area: property.value.area?.area_title
    }
  };
  pdfMobileMode = false;
  const baseReady = loadOfferBase();
  const saveResponse = await api.post(`/listings/properties/${property.value.id}/generate-offer`, {
    offer_data: offerData,
    client_name: 'Potential Client'
  });
  if (!saveResponse.data.status) {
    throw new Error(saveResponse.data?.message || 'Failed to save offer record');
  }
  const offerNumber = saveResponse.data?.data?.offer?.offer_number;
  if (!offerNumber) throw new Error('Offer number was not returned');
  offerDateLabel = formatOfferDate(saveResponse.data?.data?.offer?.created_at);
  // Same slides as desktop (renderOfferSlidesPdf). The old jsPDF-only mobile pages
  // (buildMobileOfferPdf) drifted from the desktop design; html2canvas is fine on phones
  // now that photos are downscaled first and the CRM page isn't cloned per slide.
  const blob = await buildOfferBlob(currentUser, setMobileOfferBusyText, baseReady);
  showMobileOfferReady({
    blob,
    filename: `sales-offer-${offerNumber}.pdf`,
    offerNumber,
    creatorName: currentUser?.name,
  });
};

// iOS drops programmatic downloads and window.open() once the original tap has
// been followed by async work. A fresh tap on Download PDF is what phones accept.
const presentMobileOfferDownload = ({ blob, filename, offerNumber, creatorName }) => {
  const blobUrl = URL.createObjectURL(blob);
  let pdfFile = null;
  try {
    pdfFile = new File([blob], filename, { type: 'application/pdf' });
  } catch {
    pdfFile = null;
  }
  if (!isIosOfferDevice()) {
    const link = document.createElement('a');
    link.href = blobUrl;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();
  }

  return Swal.fire({
    icon: 'success',
    title: 'Offer ready',
    html: `
      <div style="text-align: left;">
        <p><strong>Offer Number:</strong> ${escapeOfferHtml(offerNumber)}</p>
        <p><strong>Created By:</strong> ${escapeOfferHtml(creatorName || 'You')}</p>
        <p><strong>Date:</strong> ${escapeOfferHtml(new Date().toLocaleString())}</p>
        <p style="margin-top: 12px;">Tap Download PDF. On iPhone, choose Save to Files from the share sheet.</p>
      </div>
      <button type="button" id="offer-pdf-download"
        style="display:inline-block;margin-top:16px;background: var(--gradient-primary) !important;color: #ffffff !important;padding:12px 22px;border-radius:8px;border:0;font-weight:600;">
        Download PDF
      </button>
    `,
    showConfirmButton: false,
    showCloseButton: true,
    allowOutsideClick: true,
    didOpen: () => {
      const button = document.getElementById('offer-pdf-download');
      if (!button) return;
      button.addEventListener('click', () => {
        let canShareFile = false;
        try {
          canShareFile = !!(pdfFile && navigator.canShare && navigator.canShare({ files: [pdfFile] }));
        } catch {
          canShareFile = false;
        }
        if (canShareFile) {
          navigator.share({ files: [pdfFile], title: filename }).catch((err) => {
            if (err?.name === 'AbortError') return;
            const fallback = document.createElement('a');
            fallback.href = blobUrl;
            fallback.download = filename;
            document.body.appendChild(fallback);
            fallback.click();
            fallback.remove();
          });
          return;
        }
        const fallback = document.createElement('a');
        fallback.href = blobUrl;
        fallback.download = filename;
        document.body.appendChild(fallback);
        fallback.click();
        fallback.remove();
      });
    },
    didClose: () => {
      setTimeout(() => URL.revokeObjectURL(blobUrl), 180000);
    },
  });
};

/**
 * Builds the offer PDF from the HTML slides (createNewDesignContent) with html2canvas — used
 * by BOTH desktop and mobile so the two offers are identical. Call after the photos and
 * card icons are preloaded (preloadDesktopOfferImages / preloadOfferCardIcons).
 * onProgress(text) updates whatever progress UI the caller shows.
 * part: see createNewDesignContent — 'thanks' needs no photo preloading.
 */
const renderOfferSlidesPdf = async (currentUser, onProgress = () => {}, part = 'all') => {
  const { jsPDF, html2pdf } = await loadOfferPdfLibs();
  pdfDesktopMode = true;
  const pdfContent = createNewDesignContent(currentUser, part);
  onProgress('Building the offer pages…');

  // Load every slide's images up front, in parallel, instead of letting each
  // html2canvas pass block on network fetches one slide at a time — this is
  // what was actually eating into the per-slide render timeout.
  const imgs = [...pdfContent.querySelectorAll('img')];
  await Promise.allSettled(imgs.map((img) => {
    if (img.complete) return Promise.resolve();
    return new Promise((resolve) => {
      img.addEventListener('load', resolve, { once: true });
      img.addEventListener('error', resolve, { once: true });
      setTimeout(resolve, 10000);
    });
  }));

  // html2canvas clones the WHOLE document into an iframe before drawing — once per
  // slide here. With the offer opened from the property popup on top of All Listings /
  // the Kanban board, that meant copying the entire CRM page 8–10 times, which is what
  // made the offer so slow. Only html2pdf's overlay (which holds the slide) is ever
  // drawn, so skip every other top-level node while cloning. Output is unchanged.
  const keepOnlyOfferOverlay = (el) =>
    el.parentElement === document.body && !el.classList?.contains('html2pdf__overlay');

  const options = {
    html2canvas: {
      scale: 2, useCORS: true, logging: false, allowTaint: true, scrollX: 0, scrollY: 0,
      ignoreElements: keepOnlyOfferOverlay,
    },
  };

  const withTimeout = (promise, ms, message) => Promise.race([
    promise,
    new Promise((_, reject) => setTimeout(() => reject(new Error(message)), ms)),
  ]);

  const slideElements = [...pdfContent.children];
  const pdf = new jsPDF({ unit: 'mm', format: [210, 148], orientation: 'landscape' });

  for (let i = 0; i < slideElements.length; i++) {
    const slideCanvas = await withTimeout(
      html2pdf().set(options).from(slideElements[i]).toCanvas().get('canvas'),
      60000,
      `Slide ${i + 1} of ${slideElements.length} timed out rendering`
    );
    // 0.92: visually identical to 0.98 for photos, but a much smaller/faster PDF.
    const imgData = slideCanvas.toDataURL('image/jpeg', 0.92);
    slideCanvas.width = 0;
    slideCanvas.height = 0;
    if (i > 0) pdf.addPage([210, 148], 'landscape');
    pdf.addImage(imgData, 'JPEG', 0, 0, 210, 148);
  }

  onProgress('Finishing the PDF…');
  if (part !== 'thanks') {
    await paintPaymentDetailsPage(pdf, pdfContent);
    await paintAmenitiesPage(pdf, pdfContent);
    paintCoverBadge(pdf, pdfContent);
  }
  if (part !== 'base') await paintThankYouCallLink(pdf, pdfContent);
  return pdf;
};

// Shared offer file: every slide except the thank-you page is the same for every agent,
// so it is built once per listing version, stored on the server (offer-base endpoints)
// and reused. Only the thank-you page (agent name, phone, date) is drawn per download.
// Bump when the slide design changes so stored files from the old design are not reused.
const OFFER_BASE_DESIGN_VERSION = 1;

// Two 53-bit string hashes (cyrb53) → 28 hex chars. Only a cache key, not security.
const hashOfferString = (str) => {
  const cyrb53 = (seed) => {
    let h1 = 0xdeadbeef ^ seed;
    let h2 = 0x41c6ce57 ^ seed;
    for (let i = 0; i < str.length; i++) {
      const ch = str.charCodeAt(i);
      h1 = Math.imul(h1 ^ ch, 2654435761);
      h2 = Math.imul(h2 ^ ch, 1597334677);
    }
    h1 = Math.imul(h1 ^ (h1 >>> 16), 2246822507) ^ Math.imul(h2 ^ (h2 >>> 13), 3266489909);
    h2 = Math.imul(h2 ^ (h2 >>> 16), 2246822507) ^ Math.imul(h1 ^ (h1 >>> 13), 3266489909);
    return (4294967296 * (2097151 & h2) + (h1 >>> 0)).toString(16).padStart(14, '0');
  };
  return cyrb53(1) + cyrb53(2);
};

// Key = hash of exactly what the shared slides show, so editing the listing, its photos,
// project or payment plan gives a new key and the stored file is rebuilt on its own.
// Built as an HTML string (no DOM) so no photos are fetched just to compute it. Canvas-
// drawn data: images vary by browser/OS fonts, so they are left out; the listing values
// they draw (status badge, feature pills) are added to the key instead.
const offerBaseKey = () => {
  const desktopMode = pdfDesktopMode;
  pdfDesktopMode = false; // original photo URLs, not this session's downscaled copies
  try {
    const html = buildOfferSlidesHtml(null, 'base').replace(/data:[^"')\s]*/g, '');
    return hashOfferString(JSON.stringify([
      OFFER_BASE_DESIGN_VERSION,
      html,
      paymentSlideModel,
      property.value?.listing_status,
      property.value?.project?.features,
    ]));
  } finally {
    pdfDesktopMode = desktopMode;
  }
};

// Start this before saving the offer record so the download overlaps with it.
const loadOfferBase = async () => {
  const listingId = property.value.id;
  const key = offerBaseKey();
  try {
    const response = await api.get(`/listings/properties/${listingId}/offer-base`, {
      params: { key },
      responseType: 'arraybuffer',
    });
    const bytes = response.status === 200 && response.data?.byteLength ? response.data : null;
    return { listingId, key, bytes };
  } catch (error) {
    console.warn('Stored offer file unavailable, building it:', error?.message);
    return { listingId, key, bytes: null };
  }
};

const renderOfferBase = async (currentUser, onProgress) => {
  onProgress('Preparing images…');
  await Promise.all([preloadDesktopOfferImages(), preloadOfferCardIcons()]);
  return (await renderOfferSlidesPdf(currentUser, onProgress, 'base')).output('arraybuffer');
};

const storeOfferBase = (base, bytes) => {
  const form = new FormData();
  form.append('key', base.key);
  form.append('file', new Blob([bytes], { type: 'application/pdf' }), 'offer-base.pdf');
  return api.post(`/listings/properties/${base.listingId}/offer-base`, form, {
    headers: { 'Content-Type': 'multipart/form-data' },
  });
};

/**
 * The finished offer: the stored shared part (built and uploaded here when this listing
 * version has none yet) plus a freshly drawn thank-you page for currentUser.
 */
const buildOfferBlob = async (currentUser, onProgress, baseReady) => {
  const base = await baseReady;
  let baseBytes = base.bytes;
  if (!baseBytes) {
    baseBytes = await renderOfferBase(currentUser, onProgress);
    // Not awaited: a failed upload only means the next download builds it again.
    storeOfferBase(base, baseBytes)
      .catch((error) => console.warn('Could not store the offer file:', error?.message));
  }

  onProgress('Adding your contact page…');
  const thanksBytes = (await renderOfferSlidesPdf(currentUser, onProgress, 'thanks')).output('arraybuffer');
  onProgress('Finishing the PDF…');
  const { PDFDocument } = await import('pdf-lib');
  const doc = await PDFDocument.load(baseBytes);
  const thanks = await PDFDocument.load(thanksBytes);
  (await doc.copyPages(thanks, thanks.getPageIndices())).forEach((page) => doc.addPage(page));
  return new Blob([await doc.save()], { type: 'application/pdf' });
};

const OFFER_LOADING_STYLE_ID = 'offer-3d-loading-styles-v4';

const ensureOfferLoadingStyles = () => {
  ['offer-3d-loading-styles', 'offer-3d-loading-styles-v2', 'offer-3d-loading-styles-v3'].forEach((id) => {
    document.getElementById(id)?.remove();
  });
  let style = document.getElementById(OFFER_LOADING_STYLE_ID);
  if (!style) {
    style = document.createElement('style');
    style.id = OFFER_LOADING_STYLE_ID;
    document.head.appendChild(style);
  }
  style.textContent = `
    .offer-loading-popup.swal2-popup {
      width: min(340px, 90vw) !important;
      padding: 0 !important;
      border-radius: 14px !important;
      background: #ffffff !important;
      box-shadow: 0 18px 48px rgba(15, 23, 42, 0.18) !important;
      overflow: hidden !important;
      border: 1px solid rgba(var(--color-primary-rgb), 0.12) !important;
    }
    .offer-loading-popup .swal2-html-container {
      margin: 0 !important;
      padding: 0 !important;
      overflow: visible !important;
    }
    .offer-loader {
      display: flex;
      flex-direction: column;
      align-items: center;
      text-align: center;
      font-family: Montserrat, Arial, Helvetica, sans-serif;
      padding: 22px 22px 22px;
      background: #ffffff;
      color: var(--color-primary);
    }
    /* "Toaster House": the sales-agent house strains, then POPs the offer out of
       its chimney. Only transform + opacity animate, so it runs on the GPU
       compositor and never slows the PDF build on the main thread. */
    .offer-loader .ol-scene { position: relative; width: 170px; height: 110px; margin: 0 0 12px; }
    .offer-loader .ol-scene * { position: absolute; display: block; }
    .offer-loader .ol-scene svg { left: 0; top: 0; width: 100%; height: 100%; }
    .offer-loader .ol-ground { left: 0; right: 0; top: 94px; height: 2px; border-radius: 2px; background: rgba(var(--color-primary-rgb), 0.15); }
    .offer-loader .ol-shadow { left: 68px; top: 92px; width: 64px; height: 6px; border-radius: 50%; background: rgba(15, 23, 42, 0.1); }
    .offer-loader .ol-fly { left: 102px; top: 28px; width: 22px; height: 28px; animation: olFlyX 6s linear infinite; will-change: transform; }
    .offer-loader .ol-pdf { left: 0; top: 0; width: 22px; height: 28px; border-radius: 3px; background: #fff; border: 1.5px solid var(--color-primary); box-shadow: 0 3px 8px rgba(15, 23, 42, 0.18); opacity: 0; animation: olFlyY 6s infinite; will-change: transform, opacity; }
    .offer-loader .ol-pdf b { left: 2px; top: 2px; right: 2px; height: 7px; border-radius: 2px; background: var(--color-primary); color: #fff; font-size: 5px; font-weight: 900; line-height: 7px; letter-spacing: 0.3px; text-align: center; }
    .offer-loader .ol-pdf i { left: 3px; height: 1.5px; border-radius: 2px; background: rgba(var(--color-primary-rgb), 0.3); }
    .offer-loader .ol-pdf i:nth-of-type(1) { top: 12px; width: 13px; }
    .offer-loader .ol-pdf i:nth-of-type(2) { top: 16px; width: 9px; }
    .offer-loader .ol-pdf i:nth-of-type(3) { top: 20px; width: 11px; }
    .offer-loader .ol-seal { left: 10px; top: 15px; width: 14px; height: 14px; border-radius: 50%; background: radial-gradient(circle at 35% 30%, #f8dc7a, #d4a72c 60%, #a87d14); color: #fff; font-size: 8px; line-height: 14px; text-align: center; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.25); opacity: 0; animation: olSeal 6s ease-out infinite; }
    .offer-loader .ol-house { left: 70px; top: 26px; width: 60px; height: 68px; transform-origin: 50% 100%; animation: olHouse 6s ease-in-out infinite; will-change: transform; }
    .offer-loader .ol-chim { left: 38px; top: 4px; width: 10px; height: 18px; border-radius: 2px 2px 0 0; background: #5a2f6b; }
    .offer-loader .ol-chim::before { content: ""; position: absolute; left: -2px; top: 0; width: 14px; height: 4px; border-radius: 2px; background: #4a2559; }
    .offer-loader .ol-roof { left: 0; top: 6px; width: 60px; height: 26px; }
    .offer-loader .ol-body { left: 6px; top: 30px; width: 48px; height: 38px; border-radius: 4px; background: var(--color-primary); }
    .offer-loader .ol-eye { top: 5px; width: 13px; height: 13px; border-radius: 4px; background: #fff; overflow: hidden; }
    .offer-loader .ol-eye--l { left: 7px; animation: olBlink 6s infinite; }
    .offer-loader .ol-eye--r { left: 28px; animation: olWink 6s infinite; }
    .offer-loader .ol-pupil { left: 4px; top: 5px; width: 5px; height: 5px; border-radius: 50%; background: #1e1b2e; animation: olLook 6s ease-in-out infinite; }
    .offer-loader .ol-cheek { top: 19px; width: 6px; height: 3px; border-radius: 50%; background: #ff8fab; opacity: 0.6; }
    .offer-loader .ol-cheek--l { left: 5px; }
    .offer-loader .ol-cheek--r { left: 37px; }
    .offer-loader .ol-mouth { left: 19px; top: 20px; width: 10px; height: 5px; border-radius: 0 0 6px 6px; background: #2a1533; transform-origin: 50% 0; animation: olMouth 6s ease-in-out infinite; }
    .offer-loader .ol-tie { left: 20px; top: 27px; width: 8px; height: 11px; }
    .offer-loader .ol-sweat { left: 62px; top: 34px; width: 6px; height: 8px; border-radius: 50% 50% 50% 50% / 60% 60% 40% 40%; background: #7dd3fc; opacity: 0; animation: olSweat 6s ease-in infinite; }
    .offer-loader .ol-sweat--2 { left: 132px; top: 40px; animation-delay: 0.25s; }
    .offer-loader .ol-puff { left: 104px; top: 22px; width: 10px; height: 10px; border-radius: 50%; background: #e2e8f0; opacity: 0; animation: olPuff 6s ease-out infinite; }
    .offer-loader .ol-puff--2 { left: 112px; top: 18px; width: 7px; height: 7px; animation-delay: 0.05s; }
    .offer-loader .ol-pop { left: 82px; top: -2px; font-size: 12px; font-weight: 900; letter-spacing: 0.5px; color: #d4a72c; text-shadow: 0 1px 0 #8a6510; opacity: 0; animation: olPop 6s ease-out infinite; }
    .offer-loader .ol-spark { width: 9px; height: 9px; color: #d4a72c; opacity: 0; animation: olSpark 6s ease-out infinite; }
    .offer-loader .ol-spark--1 { left: 16px; top: 2px; }
    .offer-loader .ol-spark--2 { left: 54px; top: 6px; animation-delay: 0.08s; }
    .offer-loader .ol-spark--3 { left: 42px; top: -10px; animation-delay: 0.16s; }
    .offer-loader .ol-bubble { left: 0; top: 0; padding: 3px 7px; border-radius: 9px; background: #fff; border: 1.5px solid var(--color-primary); color: var(--color-primary); font-size: 9px; font-weight: 800; line-height: 12px; white-space: nowrap; transform-origin: 25% 100%; opacity: 0; animation: olBubble 6s ease-out infinite; }
    .offer-loader .ol-bubble::after { content: ""; position: absolute; left: 20px; bottom: -5px; width: 7px; height: 7px; background: #fff; border-right: 1.5px solid var(--color-primary); border-bottom: 1.5px solid var(--color-primary); transform: rotate(45deg); }
    .offer-loader .ol-agent-shadow { left: 2px; top: 92px; width: 44px; height: 5px; border-radius: 50%; background: rgba(15, 23, 42, 0.12); }
    .offer-loader .ol-agent { left: 6px; top: 28px; width: 36px; height: 66px; transform-origin: 55% 100%; animation: olAgent 6s ease-in-out infinite; will-change: transform; }
    .offer-loader .ol-agent svg { overflow: visible; }
    .offer-loader .ol-arm { left: 23.5px; top: 14px; width: 5px; height: 19px; border-radius: 2.5px; background: linear-gradient(90deg, #262b42, #181b2b); transform-origin: 50% 2.5px; animation: olArm 6s ease-in-out infinite, olArmHide 6s linear infinite; will-change: transform; }
    .offer-loader .ol-warm { left: 29.5px; top: 42px; width: 5px; height: 19px; border-radius: 2.5px; background: linear-gradient(90deg, #262b42, #181b2b); transform-origin: 50% 2.5px; opacity: 0; animation: olWrite 6s ease-in-out infinite; will-change: transform, opacity; }
    .offer-loader .ol-warm::before { content: ""; position: absolute; left: 0; bottom: 0; width: 5px; height: 2.5px; background: #fff; border-bottom: 1px solid #d4a72c; }
    .offer-loader .ol-warm::after { content: ""; position: absolute; left: -0.5px; bottom: -4px; width: 6px; height: 5.5px; border-radius: 45%; background: #e8b98f; }
    .offer-loader .ol-arm::before { content: ""; position: absolute; left: 0; bottom: 0; width: 5px; height: 2.5px; background: #fff; border-bottom: 1px solid #d4a72c; }
    .offer-loader .ol-arm::after { content: ""; position: absolute; left: -0.5px; bottom: -4px; width: 6px; height: 5.5px; border-radius: 45%; background: #e8b98f; }
    .offer-loader .ol-msg { left: -4px; right: -4px; top: -6px; padding: 4px 6px; border-radius: 999px; background: linear-gradient(90deg, #5a2f6b, #733E87); color: #fff; font-size: 8.5px; font-weight: 800; line-height: 12px; letter-spacing: 0; white-space: nowrap; text-align: center; box-shadow: 0 4px 10px rgba(90, 47, 107, 0.3); opacity: 0; animation: olMsg 6s ease-out infinite; }
    .offer-loader .ol-msg b { display: inline; position: static; color: #f3cf5a; }
    .offer-loader .ol-larm { left: 9.4px; top: 15.6px; width: 4.8px; height: 20px; border-radius: 2.4px; background: #2a2f48; transform-origin: 50% 2px; transform: rotate(5deg); animation: olLArm 6s ease-in-out infinite; will-change: transform; }
    .offer-loader .ol-larm::before { content: ""; position: absolute; left: 0; bottom: 0; width: 4.8px; height: 2px; background: #fff; }
    .offer-loader .ol-larm::after { content: ""; position: absolute; left: -0.4px; bottom: -4.4px; width: 5.6px; height: 5.4px; border-radius: 45%; background: #e8b98f; }
    .offer-loader .ol-pen { left: 3.6px; bottom: -8.5px; width: 1.5px; height: 7px; border-radius: 1px; background: linear-gradient(#f3cf5a, #a87d14); transform: rotate(18deg); }
    .offer-loader .ol-lid { left: 0; top: -6px; width: 15px; height: 9px; border-radius: 1.6px 1.6px 0 0; background: #8d5329; box-shadow: inset 0 0 0 1px #5c3216; transform-origin: 50% 100%; transform: scaleY(0); animation: olLid 6s ease-in-out infinite; }
    .offer-loader .ol-paper { left: 2px; top: 1.3px; width: 11px; height: 6.4px; border-radius: 0.6px; background: #fff linear-gradient(#cbd5e1, #cbd5e1) 1.5px 1.4px / 7px 0.7px no-repeat; }
    .offer-loader .ol-sig { left: 1.5px; top: 4.2px; width: 7.5px; height: 1px; border-radius: 1px; background: #733E87; transform-origin: 0 50%; transform: scaleX(0); animation: olSig 6s linear infinite; }
    .offer-loader .ol-leg { top: 39.5px; width: 8px; height: 26px; transform-origin: 50% 1px; will-change: transform; }
    .offer-loader .ol-leg svg { overflow: visible; }
    .offer-loader .ol-leg--l { left: 12px; animation: olLegL 6s ease-in-out infinite; }
    .offer-loader .ol-leg--r { left: 19.5px; animation: olLegR 6s ease-in-out infinite; }
    .offer-loader .ol-case { left: 8.2px; top: 65.2px; width: 15px; height: 14px; transform-origin: 50% 90%; animation: olCase 6s ease-in-out infinite; will-change: transform, opacity; }
    .offer-loader .ol-agent-eyes { left: 0; top: 0; width: 36px; height: 66px; animation: olAgentBlink 6s infinite; transform-origin: 20px 7px; }
    .offer-loader__label {
      margin: 0 0 6px;
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.4px;
      color: var(--color-primary);
      line-height: 1.25;
    }
    .offer-loader__status {
      margin: 0;
      min-height: 16px;
      font-size: 12px;
      font-weight: 500;
      color: #475569;
      line-height: 1.35;
    }
    .offer-loader__quips {
      position: relative;
      width: 100%;
      height: 16px;
      margin: 4px 0 0;
      font-size: 11px;
      font-style: italic;
      color: #94a3b8;
      line-height: 16px;
    }
    .offer-loader__quips span {
      position: absolute;
      inset: 0;
      opacity: 0;
      animation: olQuip 14.4s ease-in-out infinite;
    }
    .offer-loader__quips span:nth-child(2) { animation-delay: 2.4s; }
    .offer-loader__quips span:nth-child(3) { animation-delay: 4.8s; }
    .offer-loader__quips span:nth-child(4) { animation-delay: 7.2s; }
    .offer-loader__quips span:nth-child(5) { animation-delay: 9.6s; }
    .offer-loader__quips span:nth-child(6) { animation-delay: 12s; }
    .offer-loader__bar {
      position: relative;
      width: 120px;
      height: 3px;
      margin: 14px 0 0;
      border-radius: 999px;
      overflow: hidden;
      background: rgba(var(--color-primary-rgb), 0.1);
    }
    .offer-loader__bar span {
      position: absolute;
      inset: 0 auto 0 0;
      width: 45%;
      border-radius: 999px;
      background: var(--gradient-primary);
      animation: olBar 1.1s ease-in-out infinite;
      will-change: transform;
    }
    @keyframes olHouse {
      0% { transform: translateX(0) scale(1); }
      3% { transform: translateX(-1px) scale(1.01, 0.98); }
      6% { transform: translateX(1px) scale(1.02, 0.96); }
      9% { transform: translateX(-1.5px) scale(1.03, 0.94); }
      12% { transform: translateX(1.5px) scale(1.05, 0.92); }
      15% { transform: translateX(-2px) scale(1.07, 0.89); }
      18% { transform: translateX(2px) scale(1.08, 0.86); }
      20% { transform: translateX(0) scale(0.92, 1.14); }
      23% { transform: translateX(0) scale(1.03, 0.97); }
      26%, 100% { transform: translateX(0) scale(1); }
    }
    @keyframes olFlyX {
      0%, 19% { transform: translateX(0); }
      36%, 40% { transform: translateX(-74px); }
      44%, 100% { transform: translateX(-69px); }
    }
    @keyframes olFlyY {
      0%, 19% { transform: translateY(0) rotate(0) scale(1); opacity: 0; animation-timing-function: ease-out; }
      20% { transform: translateY(-6px) rotate(-40deg) scale(1); opacity: 1; animation-timing-function: ease-out; }
      28% { transform: translateY(-40px) rotate(-200deg) scale(1); animation-timing-function: ease-in; }
      36% { transform: translateY(-27px) rotate(-360deg) scale(1); animation-timing-function: ease-out; }
      38% { transform: translateY(-23px) rotate(-360deg) scale(1); }
      40% { transform: translateY(-27px) rotate(-360deg) scale(1); }
      44% { transform: translateY(1px) rotate(-360deg) scale(1.15); opacity: 1; }
      48% { transform: translateY(-1px) rotate(-360deg) scale(1.3); opacity: 1; }
      55% { transform: translateY(6px) rotate(-360deg) scale(2.8); opacity: 0; }
      100% { transform: translateY(6px) rotate(-360deg) scale(2.8); opacity: 0; }
    }
    @keyframes olSeal {
      0%, 37% { transform: scale(0) rotate(-90deg); opacity: 0; }
      39% { transform: scale(1.4) rotate(8deg); opacity: 1; }
      41%, 100% { transform: scale(1) rotate(0); opacity: 1; }
    }
    @keyframes olLook {
      0%, 18% { transform: translate(0, 1px); }
      20% { transform: translate(1px, -4px); }
      28% { transform: translate(-2px, -5px); }
      36%, 56% { transform: translate(-4px, 0); }
      62%, 80% { transform: translate(-4px, 2px); }
      86%, 96% { transform: translate(-1px, 1px); }
      100% { transform: translate(0, 1px); }
    }
    @keyframes olBlink {
      0%, 9% { transform: scaleY(1); }
      10% { transform: scaleY(0.1); }
      11%, 100% { transform: scaleY(1); }
    }
    @keyframes olWink {
      0%, 9% { transform: scaleY(1); }
      10% { transform: scaleY(0.1); }
      11%, 87% { transform: scaleY(1); }
      88.5%, 91.5% { transform: scaleY(0.12); }
      93%, 100% { transform: scaleY(1); }
    }
    @keyframes olMouth {
      0%, 18% { transform: scale(1, 0.5); }
      20% { transform: scale(0.8, 2); }
      28% { transform: scale(0.8, 1.8); }
      34%, 96% { transform: scale(1.4, 1.2); }
      100% { transform: scale(1, 0.5); }
    }
    @keyframes olSweat {
      0%, 4% { transform: translateY(0) scale(0.3); opacity: 0; }
      7% { transform: translateY(0) scale(1); opacity: 1; }
      18%, 100% { transform: translateY(16px) scale(1); opacity: 0; }
    }
    @keyframes olPuff {
      0%, 19% { transform: scale(0.2); opacity: 0; }
      21% { transform: scale(1); opacity: 1; }
      30%, 100% { transform: scale(2) translate(4px, -8px); opacity: 0; }
    }
    @keyframes olPop {
      0%, 19% { transform: rotate(-14deg) scale(0); opacity: 0; }
      22% { transform: rotate(-14deg) scale(1.4); opacity: 1; }
      25% { transform: rotate(-10deg) scale(1); opacity: 1; }
      32%, 100% { transform: rotate(-10deg) scale(1) translateY(-4px); opacity: 0; }
    }
    @keyframes olSpark {
      0%, 34% { transform: scale(0) rotate(0); opacity: 0; }
      38% { transform: scale(1.2) rotate(45deg); opacity: 1; }
      46%, 100% { transform: scale(0) rotate(90deg); opacity: 0; }
    }
    @keyframes olBubble {
      0%, 43% { transform: scale(0); opacity: 0; }
      46% { transform: scale(1.12); opacity: 1; }
      48%, 58% { transform: scale(1); opacity: 1; }
      61%, 100% { transform: scale(1); opacity: 0; }
    }
    @keyframes olAgent {
      0%, 20% { transform: translate(0, 0) rotate(0) scale(1, 1); }
      24% { transform: translate(0, 0) rotate(-2deg) scale(1, 1); }
      29% { transform: translate(0, 0) rotate(0) scale(1.03, 0.95); }
      33% { transform: translate(0, 0) rotate(0) scale(0.98, 1.03); }
      36% { transform: translate(0, 0) rotate(0) scale(1, 1); }
      37.5% { transform: translate(0, 0) rotate(0) scale(1.03, 0.96); }
      40% { transform: translate(0, 0) rotate(0) scale(1, 1); }
      46%, 54% { transform: translate(0, 0) rotate(2deg) scale(1, 1); }
      56%, 63% { transform: translate(0, 0) rotate(0) scale(1, 1); }
      66%, 76% { transform: translate(0, 0) rotate(0) scale(1, 1); }
      79%, 86% { transform: translate(0, 0) rotate(0) scale(1, 1); }
      88% { transform: translate(0, 1.4px) rotate(0) scale(1, 0.975); }
      90.5%, 100% { transform: translate(0, 0) rotate(0) scale(1, 1); }
    }
    @keyframes olArm {
      0% { transform: rotate(-12deg) scaleY(1); }
      5%, 17% { transform: rotate(-72deg) scaleY(1); }
      11% { transform: rotate(-64deg) scaleY(1); }
      20% { transform: rotate(-30deg) scaleY(1); }
      29% { transform: rotate(-40deg) scaleY(1); }
      33% { transform: rotate(-125deg) scaleY(1); }
      36% { transform: rotate(-160deg) scaleY(1); }
      38% { transform: rotate(-152deg) scaleY(1); }
      40% { transform: rotate(-160deg) scaleY(1); }
      44%, 54% { transform: rotate(-100deg) scaleY(0.62); }
      57%, 62% { transform: rotate(-12deg) scaleY(1); }
      64% { transform: rotate(0) scaleY(0.67); }
      65.5% { transform: rotate(-8deg) scaleY(0.62); }
      67% { transform: rotate(7deg) scaleY(0.72); }
      68.5% { transform: rotate(-7deg) scaleY(0.62); }
      70% { transform: rotate(8deg) scaleY(0.7); }
      71.5% { transform: rotate(-6deg) scaleY(0.63); }
      73% { transform: rotate(7deg) scaleY(0.71); }
      74.5% { transform: rotate(-5deg) scaleY(0.64); }
      76% { transform: rotate(4deg) scaleY(0.68); }
      77.5% { transform: rotate(-28deg) scaleY(0.8); }
      80%, 100% { transform: rotate(-12deg) scaleY(1); }
    }
    @keyframes olLArm {
      0%, 56% { transform: rotate(5deg); }
      60%, 79% { transform: rotate(-40deg); }
      80.5% { transform: rotate(-36deg); }
      86%, 100% { transform: rotate(5deg); }
    }
    @keyframes olPen {
      0%, 62.4% { opacity: 1; }
      62.5%, 79.5% { opacity: 0; }
      79.6%, 100% { opacity: 1; }
    }
    @keyframes olArmHide {
      0%, 62.4% { opacity: 1; }
      62.5%, 79.5% { opacity: 0; }
      79.6%, 100% { opacity: 1; }
    }
    @keyframes olWrite {
      0%, 62.4% { transform: rotate(0) scaleY(0.67); opacity: 0; }
      62.5% { transform: rotate(-12deg) scaleY(1); opacity: 1; }
      64% { transform: rotate(0) scaleY(0.67); }
      65.5% { transform: rotate(-8deg) scaleY(0.62); }
      67% { transform: rotate(7deg) scaleY(0.72); }
      68.5% { transform: rotate(-7deg) scaleY(0.62); }
      70% { transform: rotate(8deg) scaleY(0.7); }
      71.5% { transform: rotate(-6deg) scaleY(0.63); }
      73% { transform: rotate(7deg) scaleY(0.71); }
      74.5% { transform: rotate(-5deg) scaleY(0.64); }
      76% { transform: rotate(4deg) scaleY(0.68); }
      77.5% { transform: rotate(-28deg) scaleY(0.8); opacity: 1; }
      79.5% { transform: rotate(-12deg) scaleY(1); opacity: 1; }
      79.6%, 100% { transform: rotate(-12deg) scaleY(1); opacity: 0; }
    }
    @keyframes olLid {
      0%, 59.5% { transform: scaleY(0); }
      62.5%, 78.5% { transform: scaleY(1); }
      79.6%, 100% { transform: scaleY(0); }
    }
    @keyframes olSig {
      0%, 64% { transform: scaleX(0); }
      76%, 79% { transform: scaleX(1); }
      79.6%, 100% { transform: scaleX(0); }
    }
    @keyframes olMsg {
      0%, 88% { transform: translateY(4px) scale(0.6); opacity: 0; }
      90% { transform: translateY(0) scale(1.08); opacity: 1; }
      91.5%, 97% { transform: translateY(0) scale(1); opacity: 1; }
      99.5%, 100% { transform: translateY(-3px) scale(1); opacity: 0; }
    }
    @keyframes olLegL {
      0%, 100% { transform: rotate(0); }
    }
    @keyframes olLegR {
      0%, 100% { transform: rotate(0); }
    }
    @keyframes olAgentBlink {
      0%, 30% { transform: scaleY(1); }
      31% { transform: scaleY(0.1); }
      32%, 84% { transform: scaleY(1); }
      85% { transform: scaleY(0.1); }
      86%, 100% { transform: scaleY(1); }
    }
    @keyframes olCase {
      0%, 56% { transform: translate(0, 0) scale(1, 1); }
      60%, 79% { transform: translate(16.2px, -5.2px) scale(1, 1); }
      80% { transform: translate(16.2px, -5.2px) scale(1.1, 0.88); }
      81.5% { transform: translate(16.2px, -5.2px) scale(1, 1); }
      86%, 100% { transform: translate(0, 0) scale(1, 1); }
    }
    @keyframes olQuip {
      0% { transform: translateY(5px); opacity: 0; }
      2%, 15% { transform: translateY(0); opacity: 1; }
      17%, 100% { transform: translateY(-5px); opacity: 0; }
    }
    @keyframes olBar {
      0% { transform: translateX(-100%); }
      100% { transform: translateX(230%); }
    }
    @media (prefers-reduced-motion: reduce) {
      .offer-loader .ol-scene *, .offer-loader .ol-arm::after, .offer-loader__quips span, .offer-loader__bar span { animation: none !important; }
      .offer-loader__quips span:first-child { opacity: 1; }
      .offer-loader .ol-msg { opacity: 1; }
      .offer-loader__bar span { transform: translateX(60%); }
    }
  `;
};

const OFFER_LOADER_QUIPS = [
  'Polishing the price tag…',
  'Staging the living room…',
  'Putting the best view on page one…',
  'Our house is closing the deal…',
  'Crunching the numbers, gently…',
  'Getting ready to wow your client…',
];

const OFFER_LOADER_STAR = '<svg viewBox="0 0 10 10"><path d="M5 0l1.2 3.8L10 5 6.2 6.2 5 10 3.8 6.2 0 5l3.8-1.2Z" fill="currentColor"/></svg>';

// Shared by the desktop popup and the mobile bottom panel; statusId is the
// node the progress callbacks write into.
const buildOfferLoaderScene = (statusId, status) => `
  <div class="ol-scene" aria-hidden="true">
    <span class="ol-ground"></span>
    <span class="ol-shadow"></span>
    <span class="ol-house">
      <span class="ol-chim"></span>
      <span class="ol-roof"><svg viewBox="0 0 60 26"><path d="M30 1 59 25H1Z" fill="#5a2f6b" stroke="#5a2f6b" stroke-width="2" stroke-linejoin="round"/></svg></span>
      <span class="ol-body">
        <span class="ol-eye ol-eye--l"><span class="ol-pupil"></span></span>
        <span class="ol-eye ol-eye--r"><span class="ol-pupil"></span></span>
        <span class="ol-cheek ol-cheek--l"></span>
        <span class="ol-cheek ol-cheek--r"></span>
        <span class="ol-mouth"></span>
        <span class="ol-tie"><svg viewBox="0 0 8 11"><path d="M2 0h4L5 2.2H3Z" fill="#a87d14"/><path d="M3 2.2h2l1.6 6.3L4 11 1.4 8.5Z" fill="#d4a72c"/></svg></span>
      </span>
    </span>
    <span class="ol-agent-shadow"></span>
    <span class="ol-agent">
      <span class="ol-leg ol-leg--r"><svg viewBox="19.5 39.5 8 26"><path d="M20.4 40h4.3l-.4 22H20z" fill="#1b1e2e"/><path d="M22.4 41.5v19" stroke="#2c3148" stroke-width=".5"/><path d="M20 61.6h5.3q1.9 0 1.3 3.6H20z" fill="#0c0c12"/><path d="M21 63.2h3.6" stroke="#4a4a5c" stroke-width=".6" stroke-linecap="round"/></svg></span>
      <span class="ol-leg ol-leg--l"><svg viewBox="12 39.5 8 26"><path d="M14.2 40h4.3l.4 22h-4.3z" fill="#20243a"/><path d="M16.6 41.5v19" stroke="#2c3148" stroke-width=".5"/><path d="M13.6 61.6h5.3v3.6h-6.6q-.6-3.6 1.3-3.6z" fill="#0c0c12"/><path d="M13.3 63.2h3.6" stroke="#4a4a5c" stroke-width=".6" stroke-linecap="round"/></svg></span>
      <svg viewBox="0 0 36 66">
        <defs><linearGradient id="olSuit" x1="0" x2="1" y1="0" y2="0"><stop offset="0" stop-color="#2d3350"/><stop offset=".5" stop-color="#1f2335"/><stop offset="1" stop-color="#141726"/></linearGradient></defs>
        <path d="M11.4 19q0-5.6 8.6-5.6t8.6 5.6v22.4q-8.6 2-17.2 0z" fill="url(#olSuit)"/>
        <path d="M12.4 18.4q1.6-3.4 5-4.2" stroke="#454c70" stroke-width=".7" fill="none" stroke-linecap="round"/>
        <path d="M11.6 38.6q8.4 1.8 16.8 0" stroke="#11131f" stroke-width=".8" fill="none"/>
        <path d="M17.4 13.6 20 23.5l2.6-9.9z" fill="#fff"/>
        <path d="M19.2 16h1.6l.7 8.4-1.5 1.8-1.5-1.8z" fill="#733E87"/>
        <path d="M18.6 20.6h2.8" stroke="#d4a72c" stroke-width=".8"/>
        <path d="M17.4 13.6 20 23.5l-3.7-4.4 1.8-.8-2.8-2.2zM22.6 13.6 20 23.5l3.7-4.4-1.8-.8 2.8-2.2z" fill="#151827"/>
        <path d="M20 23.5v17.6" stroke="#151827" stroke-width=".5"/>
        <circle cx="20.9" cy="28.5" r=".55" fill="#3b405c"/><circle cx="20.9" cy="32.5" r=".55" fill="#3b405c"/>
        <path d="M13.8 19.2h3.2l-.4 1.5h-2.4z" fill="#d4a72c"/>
        <path d="M14.2 19.2l.8-1.6.9 1.6M15.6 19.2l.7-1.4.7 1.4" fill="#733E87"/>
        <path d="M18.4 12.2h3.2v2h-3.2z" fill="#e8b98f"/>
        <ellipse cx="15.5" cy="7.9" rx="1" ry="1.5" fill="#d9a57c"/><ellipse cx="24.5" cy="7.9" rx="1" ry="1.5" fill="#d9a57c"/>
        <ellipse cx="20" cy="7.4" rx="4.6" ry="5.4" fill="#e8b98f"/>
        <path d="M16.2 9.6q3.8 4.4 7.6 0q-1 3.2-3.8 3.2t-3.8-3.2z" fill="#d9a57c" opacity=".6"/>
        <path d="M15.2 7.4q-.6-6.6 5-6.6 5.2 0 4.8 5.6-.8-2.4-2.6-3-1.4 1.6-7.2 4z" fill="#22160d"/>
        <path d="M24.8 6.6q.4 1.2.1 2.6" stroke="#22160d" stroke-width=".9"/>
        <path d="M16.6 5.6l2 .2M21.6 5.8l2-.3" stroke="#22160d" stroke-width=".7" stroke-linecap="round"/>
        <path d="M17.8 10.1q2.2 1.5 4.4 0" stroke="#8a4a38" stroke-width=".8" fill="none" stroke-linecap="round"/>
      </svg>
      <span class="ol-agent-eyes"><svg viewBox="0 0 36 66"><circle cx="17.7" cy="7.2" r=".75" fill="#1e1b2e"/><circle cx="22.4" cy="7.2" r=".75" fill="#1e1b2e"/></svg></span>
      <span class="ol-larm"></span>
      <span class="ol-arm"></span>
    </span>
    <span class="ol-fly"><span class="ol-pdf"><b>OFFER</b><i></i><i></i><i></i><span class="ol-seal">★</span></span></span>
    <span class="ol-case"><svg viewBox="0 0 15 14"><path d="M4.4 3.4q0-3 3.1-3t3.1 3" stroke="#3a2210" stroke-width="1.1" fill="none"/><rect x="0" y="3" width="15" height="11" rx="1.6" fill="#7a4521"/><rect x="0" y="3" width="15" height="3.2" rx="1.2" fill="#8d5329"/><path d="M0 8.4h15" stroke="#5c3216" stroke-width=".6"/><rect x="2.4" y="5.4" width="2.2" height="1.8" rx=".4" fill="#d4a72c"/><rect x="10.4" y="5.4" width="2.2" height="1.8" rx=".4" fill="#d4a72c"/></svg><span class="ol-lid"><span class="ol-paper"><span class="ol-sig"></span></span></span></span>
    <span class="ol-warm"><span class="ol-pen"></span></span>
    <span class="ol-sweat"></span>
    <span class="ol-sweat ol-sweat--2"></span>
    <span class="ol-puff"></span>
    <span class="ol-puff ol-puff--2"></span>
    <span class="ol-pop">POP!</span>
    <span class="ol-spark ol-spark--1">${OFFER_LOADER_STAR}</span>
    <span class="ol-spark ol-spark--2">${OFFER_LOADER_STAR}</span>
    <span class="ol-spark ol-spark--3">${OFFER_LOADER_STAR}</span>
    <span class="ol-bubble">Here's your offer!</span>
    <span class="ol-msg"><b>✓</b> Deal! Your offer is on its way</span>
  </div>
  <div class="offer-loader__label">Sales Offer</div>
  <p id="${statusId}" class="offer-loader__status">${escapeOfferHtml(status)}</p>
  <div class="offer-loader__quips">${OFFER_LOADER_QUIPS.map((quip) => `<span>${quip}</span>`).join('')}</div>
  <div class="offer-loader__bar"><span></span></div>
`;

const buildOfferLoadingHtml = (status = 'Preparing document…') => `
  <div class="offer-loader">${buildOfferLoaderScene('offer-loading-status', status)}</div>
`;

const showOfferLoading = (status = 'Preparing document…') => {
  ensureOfferLoadingStyles();
  return Swal.fire({
    html: buildOfferLoadingHtml(status),
    allowOutsideClick: false,
    allowEscapeKey: false,
    showConfirmButton: false,
    showCloseButton: false,
    customClass: { popup: 'offer-loading-popup' },
    backdrop: 'rgba(15, 23, 42, 0.45)',
  });
};

const setOfferLoadingStatus = (text) => {
  const node = document.getElementById('offer-loading-status');
  if (node) node.textContent = text;
  else showOfferLoading(text);
};

const generatePDF = async () => {
  offerDateLabel = '';
  if (offerPdfInFlight) return;
  offerPdfInFlight = true;
  if (usesMobileOfferFlow()) {
    try {
      await generateMobileOffer();
    } catch (error) {
      console.error('PDF generation error:', error);
      const detail = error?.response?.data?.message || error?.message || 'Unknown error';
      showMobileOfferError(detail);
    } finally {
      pdfMobileMode = false;
      pdfDesktopMode = false;
      offerPdfInFlight = false;
    }
    return;
  }
  try {
    showOfferLoading('Preparing document…');

    const userData = localStorage.getItem('user');
    const currentUser = userData ? JSON.parse(userData) : null;

    // Prepare offer data
    const offerData = {
      generated_at: new Date().toISOString(),
      property_id: property.value.id,
      property_title: property.value.title || property.value.area?.area_title,
      client_name: 'Potential Client',
      generated_by: currentUser?.name,
      offer_details: {
        price: property.value.price,
        bedrooms: property.value.number_of_bedrooms,
        bathrooms: property.value.number_of_bathrooms,
        area: property.value.area?.area_title
      }
    };

    // Start fetching the stored offer file now so it overlaps with saving the offer.
    pdfMobileMode = false;
    const baseReady = loadOfferBase();

    // First, save offer to database
    const saveResponse = await api.post(`/listings/properties/${property.value.id}/generate-offer`, {
      offer_data: offerData,
      client_name: 'Potential Client'
    });

    if (!saveResponse.data.status) {
      throw new Error('Failed to save offer record');
    }

    console.log('✅ Offer saved:', saveResponse.data);

    const offerNumber = saveResponse.data.data.offer.offer_number;
    const filename = `sales-offer-${offerNumber}.pdf`;
    offerDateLabel = formatOfferDate(saveResponse.data.data.offer.created_at);

    const pdfBlob = await buildOfferBlob(currentUser, setOfferLoadingStatus, baseReady);

    proxy.$showNotification(`Sales Offer ${offerNumber} generated successfully!`, 'success');

    {
      const blobUrl = URL.createObjectURL(pdfBlob);
      const link = document.createElement('a');
      link.href = blobUrl;
      link.download = filename;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
      setTimeout(() => URL.revokeObjectURL(blobUrl), 60000);

      ensureOfferReadyStyles();
      Swal.fire({
        html: `
          ${OFFER_READY_ART}
          <p class="or-title">Your offer is ready!</p>
          <p class="or-meta" style="margin-bottom:4px;">Offer <b>${escapeOfferHtml(offerNumber)}</b> · by ${escapeOfferHtml(currentUser?.name || 'You')}</p>
          <p class="or-meta">${escapeOfferHtml(new Date().toLocaleString())} · Saved to your downloads</p>
        `,
        confirmButtonText: 'Done',
        confirmButtonColor: 'var(--color-primary)',
        showDenyButton: true,
        denyButtonText: 'Download again',
        denyButtonColor: '#64748b',
        reverseButtons: true,
        preDeny: () => {
          const againUrl = URL.createObjectURL(pdfBlob);
          const again = document.createElement('a');
          again.href = againUrl;
          again.download = filename;
          document.body.appendChild(again);
          again.click();
          again.remove();
          setTimeout(() => URL.revokeObjectURL(againUrl), 60000);
          return false;
        },
      });
    }

  } catch (error) {
    console.error('PDF generation error:', error);
    Swal.close();
    const detail = error?.response?.data?.message || error?.message || 'Unknown error';
    proxy.$showNotification(`Failed to generate PDF: ${detail}`, 'error');
  } finally {
    pdfMobileMode = false;
    pdfDesktopMode = false;
    offerPdfInFlight = false;
  }
};
/**
 * The same sales offer as "Generate Offer" (generatePDF's desktop path), handed back
 * instead of downloaded, for Match Studio's Send offer. No popups. Saves the offer
 * record exactly like Generate Offer, so it shows in this listing's offer history.
 * @returns {Promise<{ blob: Blob, filename: string, offerNumber: string }>}
 */
const buildOfferPdf = async ({ clientName = 'Potential Client', onProgress = () => {} } = {}) => {
  await propertyLoaded;
  if (!property.value) throw new Error('This listing could not be loaded.');
  if (!canGenerateOffer.value) throw new Error('Offers can only be generated for active, approved listings.');
  if (offerPdfInFlight) throw new Error('Another offer is being generated. Try again in a moment.');
  offerPdfInFlight = true;
  offerDateLabel = '';
  try {
    const userData = localStorage.getItem('user');
    const currentUser = userData ? JSON.parse(userData) : null;
    const offerData = {
      generated_at: new Date().toISOString(),
      property_id: property.value.id,
      property_title: property.value.title || property.value.area?.area_title,
      client_name: clientName,
      generated_by: currentUser?.name,
      source: 'match_studio',
      offer_details: {
        price: property.value.price,
        bedrooms: property.value.number_of_bedrooms,
        bathrooms: property.value.number_of_bathrooms,
        area: property.value.area?.area_title
      }
    };

    pdfMobileMode = false;
    const baseReady = loadOfferBase();
    onProgress('Saving the offer…');
    const saveResponse = await api.post(`/listings/properties/${property.value.id}/generate-offer`, {
      offer_data: offerData,
      client_name: clientName
    });
    if (!saveResponse.data.status) throw new Error('Failed to save offer record');

    const offerNumber = saveResponse.data.data.offer.offer_number;
    offerDateLabel = formatOfferDate(saveResponse.data.data.offer.created_at);
    const blob = await buildOfferBlob(currentUser, onProgress, baseReady);

    return { blob, filename: `sales-offer-${offerNumber}.pdf`, offerNumber };
  } finally {
    pdfMobileMode = false;
    pdfDesktopMode = false;
    offerPdfInFlight = false;
  }
};

const showOfferHistory = async () => {
  try {
    const response = await api.get(`/listings/properties/${property.value.id}/offers`);
    
    if (response.data.status) {
      const offers = response.data.data;
      
      if (offers.length === 0) {
        Swal.fire({
          title: 'No Offers',
          text: 'No offers have been generated for this property yet.',
          icon: 'info',
          confirmButtonColor: 'var(--color-primary)'
        });
        return;
      }

      // عرض قائمة العروض
      let html = '<div style="max-height: 400px; overflow-y: auto;">';
      offers.forEach(offer => {
        html += `
          <div style="border-bottom: 1px solid #e9ecef; padding: 12px; margin-bottom: 8px;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
              <div>
                
                <div style="font-size: 14px">
                  <strong style="font-size: 14px"> ${offer.creator_name || offer.creator?.name || 'Unknown'}</strong>
                </div>
                
              </div>
              <span style="font-size: 12px; color: #999;">
                 ${new Date(offer.created_at).toLocaleString()}
              </span>
            </div>
          </div>
        `;
      });
      html += '</div>';

      Swal.fire({
        title: 'Offer History',
        html: html,
        width: '600px',
        confirmButtonColor: 'var(--color-primary)',
        confirmButtonText: 'Close'
      });
    }
  } catch (error) {
    console.error('Error fetching offer history:', error);
    proxy.$showNotification('Failed to load offer history', 'error');
  }
};

// part: 'all' | 'base' (every slide except the thank-you page) | 'thanks' (only that page).
const createNewDesignContent = (currentUser, part = 'all') => {
  const container = document.createElement('div');
  container.style.cssText = 'margin:0 !important; font-family:Arial, sans-serif !important; background:#ffffff !important; width:100% !important; height:100% !important;';
  container.innerHTML = buildOfferSlidesHtml(currentUser, part);
  return container;
};

const buildOfferSlidesHtml = (currentUser, part = 'all') => {
  if (part === 'thanks') return createSlide9(currentUser);

  const hasFloorPlans = property.value?.floor_plans && Array.isArray(property.value.floor_plans) && property.value.floor_plans.length > 0;
  const hasProject = property.value?.project && property.value.project.id;
  const features = hasProject ? (Array.isArray(property.value.project?.features) ? property.value.project.features.map(f => f?.name || f?.title || f).filter(Boolean) : []) : [];
  const gallerySlides = createGallerySlides() || [];
  const paymentDetailsSlide = createPaymentDetailsSlide();

  return `
 <!-- Slide 1 - Cover -->
    ${createSlide1(currentUser)}
<!-- Slide 2 - Property Details -->
    ${createSlide2()}

    <!-- Slide 2.5 - Payment Details (only when data is present) -->
    ${paymentDetailsSlide}

    <!-- Slide 5 - Floor Plan (optional) -->
    ${hasFloorPlans ? createSlide5() : ''}

      <!-- Slide 6 - Additional Images -->
  
<!-- Slide 7 - Additional Images -->
   ${gallerySlides}

    ${hasProject ? createSlide4() : ''}

    ${features.length > 0 ? createSlide3() : ''}

    <!-- Slide 9 - Thank You Page -->
    ${part === 'all' ? createSlide9(currentUser) : ''}
  `;
};

// Offer gallery: up to 4 slides × 2 photos (Figma GALLERY layout).
const OFFER_GALLERY_MAX = 8;
const OFFER_GALLERY_PER_SLIDE = 2;
const OFFER_GALLERY_SLIDES_MAX = 4;

const createGallerySlides = () => {
  const images = (property.value?.gallery_images || []).slice(0, OFFER_GALLERY_MAX);
  const chunks = chunkArray(images, OFFER_GALLERY_PER_SLIDE).slice(0, OFFER_GALLERY_SLIDES_MAX);
  return chunks.map((chunk) => createGallerySlide(chunk)).join('');
};
const chunkArray = (arr, size = 3) => {
  const result = [];
  for (let i = 0; i < arr.length; i += size) {
    result.push(arr.slice(i, i + size));
  }
  return result;
};
const createGallerySlide = (imagesChunk) => {
  // Figma: white page, GALLERY title + gold underline, dark logo, 2 photos side-by-side, navy footer.
  const urls = imagesChunk
    .map((img) => pdfImg(getImageUrl(img.image_url || img.image_url_final)))
    .filter(Boolean);
  while (urls.length < 2) urls.push('');
  const panels = urls.slice(0, 2).map((url) => `
      <div style="flex:1 !important; height:100% !important; overflow:hidden !important; position:relative !important; background:#f3f4f6 !important; ${url ? `background-image:url('${url}') !important; background-size:cover !important; background-position:center !important; background-repeat:no-repeat !important;` : ''}"></div>`).join('');
  const heading = makeOfferSectionHeadingImg('GALLERY', { fontMm: 3.6, marginBottomMm: 0 });

  return `
  <div style="width:210mm !important; height:148mm !important; padding:0 !important; margin:0 !important; box-sizing:border-box !important; background:#ffffff !important; position:relative !important; overflow:hidden !important; font-family:Arial, Helvetica, sans-serif !important;">
    <div style="position:absolute !important; top:0 !important; left:0 !important; width:100% !important; height:137mm !important; box-sizing:border-box !important; padding:8mm 8mm 5mm 8mm !important; display:flex !important; flex-direction:column !important;">
      <div style="display:flex !important; align-items:flex-start !important; justify-content:space-between !important; flex-shrink:0 !important; margin:0 0 5mm 0 !important;">
        <div>${heading}</div>
        <img src="${pnglogo}" alt="${offerCompanyName}" style="${offerLogoCss(16, ' height:auto !important;')}" />
      </div>
      <div style="flex:1 !important; min-height:0 !important; display:flex !important; flex-direction:row !important; gap:3mm !important; overflow:hidden !important;">
        ${panels}
      </div>
    </div>
    ${createFooter()}
  </div>
  `;
};
/**
 * The project's photos in gallery order (sort_order, then as returned), for the offer:
 * slot 1 = Cover, 2 = Property Details, 3 = About Project, 4 = Amenities. With fewer
 * photos the slots wrap round the list; no photos falls back to the project's main
 * image, then the listing's photo.
 * (sort_order may start at 0 or 1, so position in the sorted list is used, not the value.)
 */
const projectImageUrlBySlot = (slot) => {
  const project = property.value?.project || {};
  const list = (Array.isArray(project.gallery_images) ? project.gallery_images : [])
    .filter((img) => img?.image_url)
    .map((img, index) => ({ img, index }))
    .sort((a, b) => {
      const ao = Number.isFinite(Number(a.img.sort_order)) ? Number(a.img.sort_order) : Infinity;
      const bo = Number.isFinite(Number(b.img.sort_order)) ? Number(b.img.sort_order) : Infinity;
      return ao - bo || a.index - b.index;
    })
    .map(({ img }) => getImageUrl(img.image_url))
    // Some projects have every photo stored twice in project_images — skip repeats so
    // photo 2 is really the next different photo (cover and details were identical).
    .filter((url, i, all) => all.indexOf(url) === i);
  if (list.length) return list[(slot - 1) % list.length];
  if (project?.image) return getImageUrl(project.image);
  return getMainImage();
};
const getProjectImageBySlot = (slot) => pdfImg(projectImageUrlBySlot(slot));

/**
 * The listing's own photos for the offer: slot 1 = the main (first) photo, slot 2 = the
 * next gallery photo that isn't the main one — falling back to the first photo.
 */
const listingImageUrlBySlot = (slot) => {
  // Original files (image_url), like the gallery slides — image_url_final is the watermark route.
  const photos = (property.value?.gallery_images || [])
    .map((img) => getImageUrl(img?.image_url || img?.image_url_final))
    .filter((url) => url && url !== '/default-property.jpg')
    .filter((url, i, all) => all.indexOf(url) === i);

  if (!photos.length) return getMainImage();
  return photos[slot - 1] || photos[0];
};
const getListingImageBySlot = (slot) => pdfImg(listingImageUrlBySlot(slot));

const OFFER_GOLD = '#C89D6E';
const OFFER_COVER_PX = 12; // px per mm — crisp bitmaps so html2canvas cannot clip these chrome bits

const offerRoundRectPath = (ctx, x, y, w, h, r) => {
  const radius = Math.min(r, w / 2, h / 2);
  ctx.beginPath();
  ctx.moveTo(x + radius, y);
  ctx.arcTo(x + w, y, x + w, y + h, radius);
  ctx.arcTo(x + w, y + h, x, y + h, radius);
  ctx.arcTo(x, y + h, x, y, radius);
  ctx.arcTo(x, y, x + w, y, radius);
  ctx.closePath();
};

/** Section title + gold underline under the first word — rasterised (html2canvas clips live text). */
const makeOfferSectionHeadingImg = (label, { fontMm = 3.1, marginBottomMm = 4.5 } = {}) => {
  const px = OFFER_COVER_PX;
  const fontPx = fontMm * px;
  const canvas = document.createElement('canvas');
  const ctx = canvas.getContext('2d');
  const text = String(label || '').toUpperCase();
  const underlineWord = text.split(/\s+/)[0] || text;
  ctx.font = `700 ${fontPx}px Arial, Helvetica, sans-serif`;
  if ('letterSpacing' in ctx) ctx.letterSpacing = `${0.55 * px}px`;
  const textW = Math.ceil(ctx.measureText(text).width);
  const propW = Math.ceil(ctx.measureText(underlineWord).width);
  const lineH = Math.round(0.9 * px);
  const gap = Math.round(1.7 * px);
  const padX = 2;
  canvas.width = textW + padX * 2;
  canvas.height = Math.ceil(fontPx * 1.15) + gap + lineH;
  ctx.font = `700 ${fontPx}px Arial, Helvetica, sans-serif`;
  if ('letterSpacing' in ctx) ctx.letterSpacing = `${0.55 * px}px`;
  ctx.fillStyle = '#0B0736';
  ctx.textBaseline = 'top';
  ctx.fillText(text, padX, 0);
  ctx.fillStyle = OFFER_GOLD;
  offerRoundRectPath(ctx, padX, Math.ceil(fontPx * 1.05) + gap - lineH, Math.max(propW * 0.92, 8 * px), lineH, lineH / 2);
  ctx.fill();
  const wMm = canvas.width / px;
  const hMm = canvas.height / px;
  const src = canvas.toDataURL('image/png');
  canvas.width = 0;
  canvas.height = 0;
  return `<img src="${src}" alt="${text}" style="width:${wMm.toFixed(2)}mm !important; height:${hMm.toFixed(2)}mm !important; display:block !important; margin:0 0 ${marginBottomMm}mm 0 !important;" />`;
};
const makePropertyOfferHeadingImg = () => makeOfferSectionHeadingImg('PROPERTY OFFER', { marginBottomMm: 4.5 });

/** Gold FOR SALE (or FOR RENT) pill — rasterised so corners never clip the label. */
const makeOfferStatusBadgeImg = (label) => {
  const px = OFFER_COVER_PX;
  const fontPx = 2.7 * px;
  const padX = Math.round(5 * px);
  const padY = Math.round(2.3 * px);
  const canvas = document.createElement('canvas');
  const ctx = canvas.getContext('2d');
  ctx.font = `700 ${fontPx}px Arial, Helvetica, sans-serif`;
  if ('letterSpacing' in ctx) ctx.letterSpacing = `${0.35 * px}px`;
  const textW = Math.ceil(ctx.measureText(label).width);
  canvas.width = textW + padX * 2;
  canvas.height = Math.ceil(fontPx) + padY * 2;
  ctx.fillStyle = OFFER_GOLD;
  offerRoundRectPath(ctx, 0, 0, canvas.width, canvas.height, Math.round(1.6 * px));
  ctx.fill();
  ctx.font = `700 ${fontPx}px Arial, Helvetica, sans-serif`;
  if ('letterSpacing' in ctx) ctx.letterSpacing = `${0.35 * px}px`;
  ctx.fillStyle = '#ffffff';
  ctx.textBaseline = 'middle';
  ctx.textAlign = 'center';
  ctx.fillText(label, canvas.width / 2, canvas.height / 2 + 0.5);
  const wMm = canvas.width / px;
  const hMm = canvas.height / px;
  const src = canvas.toDataURL('image/png');
  canvas.width = 0;
  canvas.height = 0;
  return `<img src="${src}" alt="${label}" style="width:${wMm.toFixed(2)}mm !important; height:${hMm.toFixed(2)}mm !important; display:block !important; margin:0 0 6mm 0 !important;" />`;
};

/** Full-width navy footer strip + gold top hairline — rasterised for every slide. */
const makeOfferFooterImg = () => {
  const px = OFFER_COVER_PX;
  const w = Math.round(210 * px);
  const h = Math.round(11 * px);
  const topLine = Math.max(2, Math.round(0.55 * px));
  const canvas = document.createElement('canvas');
  canvas.width = w;
  canvas.height = h;
  const ctx = canvas.getContext('2d');
  ctx.fillStyle = '#0B0736';
  ctx.fillRect(0, 0, w, h);
  // Gold line across the top edge of the footer (Figma).
  ctx.fillStyle = OFFER_GOLD;
  ctx.fillRect(0, 0, w, topLine);
  const accentX = Math.round(8 * px);
  const accentY = Math.round(3.2 * px);
  const accentW = Math.max(2, Math.round(0.65 * px));
  const accentH = Math.round(4.6 * px);
  ctx.fillRect(accentX, accentY, accentW, accentH);
  const fontPx = 2.7 * px;
  ctx.font = `400 ${fontPx}px Arial, Helvetica, sans-serif`;
  ctx.fillStyle = '#ffffff';
  ctx.textBaseline = 'middle';
  ctx.textAlign = 'left';
  ctx.fillText(offerCompanyName, accentX + accentW + Math.round(2.6 * px), h / 2);
  ctx.textAlign = 'right';
  ctx.fillText('Powered by Altcrm', w - Math.round(8 * px), h / 2);
  const src = canvas.toDataURL('image/png');
  canvas.width = 0;
  canvas.height = 0;
  return src;
};

let offerFooterImgCache = '';
const getOfferFooterImgSrc = () => {
  if (!offerFooterImgCache) offerFooterImgCache = makeOfferFooterImg();
  return offerFooterImgCache;
};

const createSlide1 = (currentUser) => {
  const propertyTypeName = property.value?.property_type?.name || '';
  const bedrooms = property.value?.number_of_bedrooms;
  const isPlot = hidesBedsBaths(propertyTypeName); // plot / land / office: no bedrooms in subtitle
  const typeWithoutApartment = propertyTypeName.replace(/\bapartments?\b/ig, '').replace(/\s+/g, ' ').trim();
  let subtitle = typeWithoutApartment;
  if (!isPlot && bedrooms === 0) subtitle = 'Studio';
  else if (!isPlot && bedrooms) subtitle = `${bedrooms} Bedroom${Number(bedrooms) === 1 ? '' : 's'}${typeWithoutApartment ? ` ${typeWithoutApartment}` : ''}`;
  const rawLocation = property.value?.area?.area_title || property.value?.area?.title || 'Abu Dhabi, UAE';
  const locationParts = [...new Set(
    String(rawLocation).split(',').map((part) => part.trim()).filter(Boolean)
  )];
  const location = locationParts.join(', ') || 'Abu Dhabi, UAE';
  const price = formatPrice(property.value?.price) || '';
  const priceText = `AED ${price}`;
  const priceSize = priceText.length > 18 ? '5.2mm' : priceText.length > 14 ? '6.2mm' : '7mm';
  const listingStatus = property.value?.listing_status || 'Sale';
  const badgeLabel = `FOR ${String(listingStatus).replace(/^for\s+/i, '').toUpperCase()}`;
  coverBadgeLabel = '';
  const projectTitle = (
    property.value?.project?.title
    || property.value?.project?.name
    || property.value?.title
    || 'Property'
  ).toUpperCase();
  const titleSize = projectTitle.length > 24 ? '5.4mm' : projectTitle.length > 16 ? '6.2mm' : '7.2mm';
  const headingImg = makePropertyOfferHeadingImg();
  const badgeImg = makeOfferStatusBadgeImg(badgeLabel);
  // Slide 1 — match Figma cover (white left / photo right / navy footer).
  const bgImage = getProjectImageBySlot(1);
  return `
  <div id="cover-slide" style="width:210mm !important; height:148mm !important; padding:0 !important; margin:0 !important; box-sizing:border-box !important; position:relative !important; overflow:hidden !important; background:#ffffff !important; font-family:Arial, Helvetica, sans-serif !important;">
    <div style="position:absolute !important; top:0 !important; left:0 !important; width:100% !important; height:137mm !important; display:flex !important; flex-direction:row !important; box-sizing:border-box !important;">
      <div id="cover-offer-card" style="width:100mm !important; height:100% !important; background:#ffffff !important; box-sizing:border-box !important; padding:16mm 9mm 10mm 12mm !important; display:flex !important; flex-direction:column !important; justify-content:flex-start !important;">
        ${headingImg}
        ${badgeImg}
        <div style="color:#0B0736 !important; font-size:${titleSize} !important; font-weight:700 !important; line-height:1.12 !important; text-transform:uppercase !important; margin:0 0 3.2mm 0 !important; word-break:break-word !important;">${projectTitle}</div>
        <div style="color:#0B0736 !important; font-size:3.8mm !important; font-weight:600 !important; line-height:1.3 !important; margin:0 0 1.6mm 0 !important;">${subtitle}</div>
        <div style="color:#9ca3af !important; font-size:3mm !important; font-weight:400 !important; line-height:1.35 !important; margin:0 0 7mm 0 !important;">${location}</div>
        <div style="width:100% !important; height:0.3mm !important; background:#E8D6BE !important; margin:0 0 5mm 0 !important;"></div>
        <div style="color:#0B0736 !important; font-size:2.5mm !important; font-weight:700 !important; letter-spacing:0.5mm !important; text-transform:uppercase !important; margin:0 0 2mm 0 !important;">PRICE</div>
        <div style="color:#0B0736 !important; font-size:${priceSize} !important; font-weight:700 !important; line-height:1.15 !important; white-space:nowrap !important;">${priceText}</div>
      </div>
      <div style="flex:1 !important; height:100% !important; position:relative !important; overflow:hidden !important; background-image:url('${bgImage}') !important; background-size:cover !important; background-position:center !important; background-repeat:no-repeat !important;">
        <div style="position:absolute !important; top:6mm !important; right:7mm !important; z-index:10 !important;">
          <img src="${OiaLogo}" style="${offerLogoCss(15)}" />
        </div>
      </div>
    </div>
    ${createFooter()}
  </div>
  `;
};

// ---- Property Details slide (offer) — light layout: photo header + white detail panel ----
// OIA keeps exact legacy navy/purple; Luxvant uses brand tokens (never hardcode OIA purple).
const OFFER_NAVY = offerBrand.colors?.secondary || '#0B0736';
const OFFER_PURPLE = offerBrand.colors?.primary || '#733E87';

/** Line icon (lucide-style paths) as an <img> data URI — html2canvas draws it like any image. */
/**
 * The listing cards' own bed / bath / area icons, recoloured to the theme purple. Loaded
 * once before the offer is built (createSlide2 is synchronous); if they fail to load the
 * slide falls back to the drawn icons below.
 */
const OFFER_CARD_ICON_FILES = {
  bed: '/assets/icons/bedroom-icon.svg',
  bath: '/assets/icons/bathroom-icon.svg',
  area: '/assets/icons/area-size.svg',
};
const offerCardIcons = {};
const preloadOfferCardIcons = () => Promise.all(Object.entries(OFFER_CARD_ICON_FILES).map(async ([key, url]) => {
  if (offerCardIcons[key]) return;
  try {
    const svg = await (await fetch(url)).text();
    let themed = svg.replace(/"(black|#000|#000000|#0F0939)"/gi, `"${OFFER_PURPLE}"`);
    // Give the SVG its on-slide size (fits a 5mm box, aspect kept) — iOS html2canvas
    // draws SVGs at their intrinsic size, not the CSS box.
    const w = Number((themed.match(/<svg[^>]*\swidth="([\d.]+)"/) || [])[1]);
    const h = Number((themed.match(/<svg[^>]*\sheight="([\d.]+)"/) || [])[1]);
    if (w > 0 && h > 0) {
      const k = 5 / Math.max(w, h);
      themed = themed
        .replace(/(<svg[^>]*\s)width="[\d.]+"/, `$1width="${(w * k).toFixed(2)}mm"`)
        .replace(/(<svg[^>]*\s)height="[\d.]+"/, `$1height="${(h * k).toFixed(2)}mm"`);
    }
    offerCardIcons[key] = `data:image/svg+xml;charset=utf-8,${encodeURIComponent(themed)}`;
  } catch {
    // fall back to the drawn icon
  }
}));
// Card icons carry their own mm size (see preloadOfferCardIcons), so let the box follow it —
// html2canvas ignores object-fit, so a fixed square box would stretch the bed icon.
const offerImgIcon = (src, size) =>
  `<img src="${src}" style="width:auto !important; height:auto !important; max-width:${size}mm !important; max-height:${size}mm !important; display:block !important;" />`;

// sizeAttr: the SVG's own width/height. Safari/iOS html2canvas draws an SVG <img> at its
// intrinsic size and ignores the CSS box, so slide icons pass their real size ("6mm");
// otherwise they came out 48px (~12.7mm) — far too big — in the mobile offer.
const offerIconUri = (paths, { color = OFFER_PURPLE, fill = 'none', sizeAttr = '48' } = {}) => {
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${sizeAttr}" height="${sizeAttr}" viewBox="0 0 24 24" fill="${fill}" stroke="${color}" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">${paths}</svg>`;
  return `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}`;
};

const offerIcon = (paths, { color = OFFER_PURPLE, size = 6, fill = 'none' } = {}) =>
  `<img src="${offerIconUri(paths, { color, fill, sizeAttr: `${size}mm` })}" style="width:${size}mm !important; height:${size}mm !important; display:block !important;" />`;

/** Rasterise an (SVG) icon to a square PNG for jsPDF, keeping its aspect ratio (contain). */
const offerIconPng = (uri, px = 160) => new Promise((resolve) => {
  if (!uri) return resolve(null);
  const timer = setTimeout(() => resolve(null), 3000);
  const img = new Image();
  img.onload = () => {
    clearTimeout(timer);
    try {
      const canvas = document.createElement('canvas');
      canvas.width = px;
      canvas.height = px;
      const w = img.naturalWidth || px;
      const h = img.naturalHeight || px;
      const scale = Math.min(px / w, px / h);
      const dw = w * scale;
      const dh = h * scale;
      canvas.getContext('2d').drawImage(img, (px - dw) / 2, (px - dh) / 2, dw, dh);
      resolve(canvas.toDataURL('image/png'));
    } catch {
      resolve(null);
    }
  };
  img.onerror = () => {
    clearTimeout(timer);
    resolve(null);
  };
  img.src = uri;
});

const OFFER_ICON_PATHS = {
  building: '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M12 6h.01M16 6h.01M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01"/>',
  bed: '<path d="M2 20v-8a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v8"/><path d="M4 10V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/><path d="M12 4v6M2 18h20"/>',
  shower: '<path d="m4 4 2.5 2.5"/><path d="M13.5 6.5a4.95 4.95 0 0 0-7 7"/><path d="M15 5 5 15"/><path d="M14 17v.01M10 16v.01M13 13v.01M16 10v.01M11 20v.01M17 14v.01M20 11v.01"/>',
  area: '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M14 10l4-4M18 6h-3M18 6v3M10 14l-4 4M6 18h3M6 18v-3"/>',
  plot: '<path d="M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3z"/><path d="M9 3v15M15 6v15"/>',
  hardHat: '<path d="M10 10V5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v5"/><path d="M14 6a6 6 0 0 1 6 6v3"/><path d="M4 15v-3a6 6 0 0 1 6-6"/><rect x="2" y="15" width="20" height="4" rx="1"/>',
  check: '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
  star: '<path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/>',
  waves: '<path d="M2 6c.6.5 1.2 1 2.5 1C7 7 7 5 9.5 5c2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1M2 12c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1M2 18c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/>',
  city: '<path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2M10 6h4M10 10h4M10 14h4M10 18h4"/>',
  door: '<path d="M18 20V6a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v14M2 20h20M14 12v.01"/>',
  balcony: '<path d="M3 21h18M3 11h18M5 11v10M9 11v10M15 11v10M19 11v10M7 11V5a5 5 0 0 1 10 0v6"/>',
  trees: '<path d="M10 10v.2A3 3 0 0 1 8.9 16H5a3 3 0 0 1-1-5.8V10a3 3 0 0 1 6 0Z"/><path d="M7 16v6M13 19v3"/><path d="M12 19h8.3a1 1 0 0 0 .7-1.7L18 14h.3a1 1 0 0 0 .7-1.7L16 9h.2a1 1 0 0 0 .8-1.7L13 3l-1.4 1.5"/>',
  car: '<path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>',
  phone: '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/>',
};

/** Pick an icon for a feature name by keyword (falls back to a star). */
const offerFeatureIcon = (name) => {
  const n = String(name || '').toLowerCase();
  if (/sea|water|beach|marina|canal|lagoon|lake|pool|creek/.test(n)) return OFFER_ICON_PATHS.waves;
  if (/city|skyline|burj|downtown|community/.test(n)) return OFFER_ICON_PATHS.city;
  if (/floor|tower|high|low/.test(n)) return OFFER_ICON_PATHS.building;
  if (/balcony|terrace|roof/.test(n)) return OFFER_ICON_PATHS.balcony;
  if (/garden|park|green|golf|landscape/.test(n)) return OFFER_ICON_PATHS.trees;
  if (/parking|car|garage/.test(n)) return OFFER_ICON_PATHS.car;
  if (/room|maid|study|storage|laundry|powder|closet|wardrobe/.test(n)) return OFFER_ICON_PATHS.door;
  return OFFER_ICON_PATHS.star;
};

/**
 * Text as an image for the offer slides. html2canvas places live text using its own font
 * metrics, which drift with the browser zoom (text sank below its icons at <100% zoom).
 * Drawing the text with the browser's canvas first and handing html2canvas an <img> makes
 * the position exact at any zoom. Caps/digits are centred vertically in the box, so a value
 * lines up with an icon centred beside it. Font: Arial (same as the other offer slides).
 */
const OFFER_TEXT_PX_PER_MM = 14;
const offerTextImg = (text, {
  size = 3, weight = 400, color = OFFER_NAVY, spacing = 0, upper = false, maxWidth = 0,
} = {}) => {
  const str = String(text ?? '');
  const shown = upper ? str.toUpperCase() : str;
  const px = OFFER_TEXT_PX_PER_MM;
  const canvas = document.createElement('canvas');
  const ctx = canvas.getContext('2d');
  const fontCss = `${weight} ${size * px}px Arial, Helvetica, sans-serif`;
  ctx.font = fontCss;
  if ('letterSpacing' in ctx) ctx.letterSpacing = `${spacing * px}px`;
  let widthPx = Math.ceil(ctx.measureText(shown).width) + 2;
  const heightPx = Math.ceil(size * 1.3 * px);
  canvas.width = Math.max(1, widthPx);
  canvas.height = heightPx;
  ctx.font = fontCss; // resizing the canvas resets the context
  if ('letterSpacing' in ctx) ctx.letterSpacing = `${spacing * px}px`;
  ctx.fillStyle = color;
  ctx.textBaseline = 'alphabetic';
  // Arial cap height ≈ 0.716em: put the baseline so capitals sit centred in the box.
  ctx.fillText(shown, 1, heightPx / 2 + (size * px * 0.716) / 2);
  const data = canvas.toDataURL('image/png');
  let wMm = widthPx / px;
  let hMm = heightPx / px;
  if (maxWidth && wMm > maxWidth) { // shrink to fit, keeping the aspect ratio
    hMm *= maxWidth / wMm;
    wMm = maxWidth;
  }
  canvas.width = 0;
  canvas.height = 0;
  return `<img src="${data}" alt="${shown.replace(/"/g, '&quot;')}" style="width:${wMm.toFixed(2)}mm !important; height:${hMm.toFixed(2)}mm !important; max-width:none !important; display:block !important; flex-shrink:0 !important;" />`;
};

/** Star + "Features" on one baseline — html2canvas mis-aligns live flex+SVG. */
const makeFeaturesTitleImg = () => {
  const px = OFFER_COVER_PX;
  const fontPx = 3.2 * px;
  const star = 3.4 * px;
  const gap = 1.8 * px;
  const canvas = document.createElement('canvas');
  const ctx = canvas.getContext('2d');
  ctx.font = `700 ${fontPx}px Arial, Helvetica, sans-serif`;
  const textW = Math.ceil(ctx.measureText('Features').width);
  const h = Math.ceil(Math.max(star, fontPx) + 4);
  canvas.width = Math.ceil(star + gap + textW + 4);
  canvas.height = h;
  // filled gold star
  const cx = star / 2 + 1;
  const cy = h / 2;
  const spikes = 5;
  const outer = star / 2;
  const inner = outer * 0.45;
  ctx.beginPath();
  for (let i = 0; i < spikes * 2; i++) {
    const r = i % 2 === 0 ? outer : inner;
    const a = (Math.PI / 2) * -1 + (i * Math.PI) / spikes;
    const x = cx + Math.cos(a) * r;
    const y = cy + Math.sin(a) * r;
    if (i === 0) ctx.moveTo(x, y);
    else ctx.lineTo(x, y);
  }
  ctx.closePath();
  ctx.fillStyle = OFFER_GOLD;
  ctx.fill();
  ctx.font = `700 ${fontPx}px Arial, Helvetica, sans-serif`;
  ctx.fillStyle = '#0B0736';
  ctx.textBaseline = 'middle';
  ctx.fillText('Features', star + gap + 1, h / 2);
  const wMm = canvas.width / px;
  const hMm = canvas.height / px;
  const src = canvas.toDataURL('image/png');
  canvas.width = 0;
  canvas.height = 0;
  return `<img src="${src}" alt="Features" style="width:${wMm.toFixed(2)}mm !important; height:${hMm.toFixed(2)}mm !important; display:block !important; margin:0 0 2.2mm 0 !important;" />`;
};

/** Feature pill with icon + label perfectly centred (canvas). */
const makeFeaturePillImg = (label) => {
  const px = OFFER_COVER_PX;
  const fontPx = 2.15 * px;
  const iconSize = 2.6 * px;
  const padX = 2.4 * px;
  const padY = 1.35 * px;
  const gap = 1.2 * px;
  const canvas = document.createElement('canvas');
  const ctx = canvas.getContext('2d');
  ctx.font = `500 ${fontPx}px Arial, Helvetica, sans-serif`;
  const textW = Math.ceil(ctx.measureText(label).width);
  const w = Math.ceil(padX + iconSize + gap + textW + padX);
  const h = Math.ceil(Math.max(iconSize, fontPx) + padY * 2);
  canvas.width = w;
  canvas.height = h;
  // pill border
  ctx.fillStyle = '#ffffff';
  offerRoundRectPath(ctx, 0.5, 0.5, w - 1, h - 1, h / 2);
  ctx.fill();
  ctx.strokeStyle = '#d1d5db';
  ctx.lineWidth = Math.max(1, 0.25 * px);
  offerRoundRectPath(ctx, 0.5, 0.5, w - 1, h - 1, h / 2);
  ctx.stroke();
  const iconX = padX;
  const iconY = (h - iconSize) / 2;
  ctx.save();
  ctx.translate(iconX, iconY);
  ctx.strokeStyle = OFFER_GOLD;
  ctx.fillStyle = OFFER_GOLD;
  ctx.lineWidth = Math.max(1.2, iconSize / 14);
  ctx.lineCap = 'round';
  ctx.lineJoin = 'round';
  const s = iconSize / 24;
  const n = String(label || '').toLowerCase();
  // icon mark (sync canvas — no async SVG decode)
  if (/park|garden|green|tree/.test(n)) {
    ctx.beginPath();
    ctx.arc(12 * s, 10 * s, 5 * s, 0, Math.PI * 2);
    ctx.fill();
    ctx.beginPath();
    ctx.moveTo(12 * s, 14 * s);
    ctx.lineTo(12 * s, 22 * s);
    ctx.stroke();
  } else if (/sea|water|wave|marina|beach|pool/.test(n)) {
    ctx.beginPath();
    ctx.moveTo(3 * s, 10 * s); ctx.quadraticCurveTo(7 * s, 6 * s, 11 * s, 10 * s); ctx.quadraticCurveTo(15 * s, 14 * s, 21 * s, 10 * s);
    ctx.moveTo(3 * s, 15 * s); ctx.quadraticCurveTo(7 * s, 11 * s, 11 * s, 15 * s); ctx.quadraticCurveTo(15 * s, 19 * s, 21 * s, 15 * s);
    ctx.stroke();
  } else if (/floor|tower|building|high|mid|low/.test(n)) {
    ctx.strokeRect(6 * s, 3 * s, 12 * s, 18 * s);
    ctx.strokeRect(9 * s, 18 * s, 6 * s, 3 * s);
  } else if (/balcony|terrace/.test(n)) {
    ctx.beginPath();
    ctx.moveTo(3 * s, 12 * s); ctx.lineTo(21 * s, 12 * s);
    ctx.moveTo(3 * s, 21 * s); ctx.lineTo(21 * s, 21 * s);
    ctx.moveTo(6 * s, 12 * s); ctx.lineTo(6 * s, 21 * s);
    ctx.moveTo(12 * s, 12 * s); ctx.lineTo(12 * s, 21 * s);
    ctx.moveTo(18 * s, 12 * s); ctx.lineTo(18 * s, 21 * s);
    ctx.stroke();
  } else {
    ctx.beginPath();
    const cx = 12 * s; const cy = 12 * s; const outer = 8 * s; const inner = 3.5 * s;
    for (let i = 0; i < 10; i++) {
      const r = i % 2 === 0 ? outer : inner;
      const a = -Math.PI / 2 + (i * Math.PI) / 5;
      const x = cx + Math.cos(a) * r;
      const y = cy + Math.sin(a) * r;
      if (i === 0) ctx.moveTo(x, y); else ctx.lineTo(x, y);
    }
    ctx.closePath();
    ctx.fill();
  }
  ctx.restore();
  ctx.font = `500 ${fontPx}px Arial, Helvetica, sans-serif`;
  ctx.fillStyle = '#0B0736';
  ctx.textBaseline = 'middle';
  ctx.fillText(label, padX + iconSize + gap, h / 2);
  const wMm = w / px;
  const hMm = h / px;
  const src = canvas.toDataURL('image/png');
  canvas.width = 0;
  canvas.height = 0;
  return `<img src="${src}" alt="${String(label).replace(/"/g, '&quot;')}" style="width:${wMm.toFixed(2)}mm !important; height:${hMm.toFixed(2)}mm !important; display:block !important;" />`;
};

const createSlide2 = () => {
  // Figma Property Details — icon ABOVE label/value, no column rules, features close under stats.
  const bgImage = getProjectImageBySlot(2);
  const propertyType = property.value?.property_type?.name || 'N/A';
  const bedrooms = property.value?.number_of_bedrooms === 0
    ? 'Studio'
    : String(property.value?.number_of_bedrooms ?? 'N/A');
  const bathrooms = String(property.value?.number_of_bathrooms ?? 'N/A');
  const noBedsBaths = hidesBedsBaths(property.value?.property_type);
  const isBuildingOffer = isBuildingType(property.value?.property_type);
  const floorsCount = Number(property.value?.number_of_floors);
  const unitSize = property.value?.size_sqft
    ? `${formatPrice(property.value.size_sqft)} Sq Ft`
    : 'N/A';
  const completionStatus = property.value?.completion_status || 'Under Construction';
  const statusIconPaths = /complet|ready/i.test(completionStatus)
    ? OFFER_ICON_PATHS.check
    : OFFER_ICON_PATHS.hardHat;
  const goldIcon = (paths, size = 5.2) => offerIcon(paths, { color: OFFER_GOLD, size });

  // Figma cell: icon stacked on top, then grey label, then navy value. No vertical lines.
  const detailTd = (item, { widthPct = 33.33 } = {}) => {
    if (!item) {
      return `<td style="width:${widthPct}% !important; padding:0 !important; vertical-align:top !important; border:none !important;"></td>`;
    }
    const long = String(item.value).length > 14;
    const valueSize = String(item.value).length > 20 ? '2.5mm' : long ? '2.8mm' : '3.1mm';
    const wrap = long ? 'white-space:normal !important;' : 'white-space:nowrap !important;';
    return `
      <td style="width:${widthPct}% !important; padding:0 3mm 0 0 !important; vertical-align:top !important; border:none !important; box-sizing:border-box !important;">
        <div style="padding:0 2.2mm 0 0 !important; box-sizing:border-box !important;">
          <div style="margin:0 0 1.4mm 0 !important; line-height:0 !important;">${item.icon}</div>
          <div style="color:#9ca3af !important; font-size:2mm !important; font-weight:400 !important; line-height:1.15 !important; margin:0 0 0.6mm 0 !important; font-family:Arial, Helvetica, sans-serif !important;">${item.label}</div>
          <div style="color:#0B0736 !important; font-size:${valueSize} !important; font-weight:700 !important; line-height:1.2 !important; font-family:Arial, Helvetica, sans-serif !important; ${wrap} word-break:keep-all !important;">${item.value}</div>
        </div>
      </td>`;
  };

  const row1 = noBedsBaths
    ? [
        { icon: goldIcon(OFFER_ICON_PATHS.building), label: 'Property type', value: propertyType },
        { icon: goldIcon(OFFER_ICON_PATHS.area), label: 'Unit Size', value: unitSize },
        { icon: goldIcon(statusIconPaths), label: 'Completion Status', value: completionStatus },
      ]
    : [
        { icon: goldIcon(OFFER_ICON_PATHS.building), label: 'Property type', value: propertyType },
        { icon: goldIcon(OFFER_ICON_PATHS.bed), label: 'Bedrooms', value: bedrooms },
        { icon: goldIcon(OFFER_ICON_PATHS.shower), label: 'Bathrooms', value: bathrooms },
      ];

  const row2Items = noBedsBaths
    ? [
        plotSizeLabel.value
          ? { icon: goldIcon(OFFER_ICON_PATHS.plot), label: 'Plot Size', value: plotSizeLabel.value }
          : null,
        (isBuildingOffer && floorsCount > 0)
          ? { icon: goldIcon(OFFER_ICON_PATHS.building), label: 'Number of Floors', value: String(floorsCount) }
          : null,
      ].filter(Boolean)
    : [
        { icon: goldIcon(OFFER_ICON_PATHS.area), label: 'Unit Size', value: unitSize },
        { icon: goldIcon(statusIconPaths), label: 'Completion Status', value: completionStatus },
        plotSizeLabel.value
          ? { icon: goldIcon(OFFER_ICON_PATHS.plot), label: 'Plot Size', value: plotSizeLabel.value }
          : ((isBuildingOffer && floorsCount > 0)
            ? { icon: goldIcon(OFFER_ICON_PATHS.building), label: 'Number of Floors', value: String(floorsCount) }
            : null),
      ].filter(Boolean);

  // Keep listing feature order (not alpha) — same order as the property page / Figma.
  const features = (additionalFeaturesList.value || []).slice(0, 8);
  const featuresBlock = features.length ? `
    <div style="width:100% !important; margin:7mm 0 0 0 !important; padding:0 !important; box-sizing:border-box !important;">
      ${makeFeaturesTitleImg()}
      <div style="display:flex !important; flex-wrap:wrap !important; gap:1.4mm 1.6mm !important; align-items:center !important;">
        ${features.map((feature) => makeFeaturePillImg(feature)).join('')}
      </div>
    </div>` : '';

  const headingImg = makeOfferSectionHeadingImg('PROPERTY DETAILS', { fontMm: 3.2, marginBottomMm: 5.5 });
  const row2Cols = row2Items.length;
  const row2Width = row2Cols === 2 ? 33.33 : (row2Cols === 1 ? 50 : 33.33);

  return `
  <div id="property-details-slide" style="width:210mm !important; height:148mm !important; padding:0 !important; margin:0 !important; box-sizing:border-box !important; position:relative !important; overflow:hidden !important; background:#ffffff !important; font-family:Arial, Helvetica, sans-serif !important;">
    <div style="position:absolute !important; top:0 !important; left:0 !important; width:100% !important; height:137mm !important; display:flex !important; flex-direction:row !important; box-sizing:border-box !important;">
      <div style="width:100mm !important; height:100% !important; background:#ffffff !important; box-sizing:border-box !important; padding:8mm 5mm 5mm 8mm !important; display:flex !important; flex-direction:column !important; justify-content:flex-start !important;">
        ${headingImg}
        <table style="width:100% !important; border-collapse:collapse !important; border-spacing:0 !important; table-layout:fixed !important; margin:0 0 6.5mm 0 !important;">
          <tr>
            ${detailTd(row1[0])}
            ${detailTd(row1[1])}
            ${detailTd(row1[2])}
          </tr>
        </table>
        ${row2Cols ? `
        <table style="width:100% !important; border-collapse:collapse !important; border-spacing:0 !important; table-layout:fixed !important; margin:0 !important;">
          <tr>
            ${row2Items.map((item) => detailTd(item, { widthPct: row2Width })).join('')}
            ${row2Cols < 3 ? detailTd(null, { widthPct: 100 - row2Width * row2Cols }) : ''}
          </tr>
        </table>` : ''}
        ${featuresBlock}
      </div>
      <div style="flex:1 !important; height:100% !important; position:relative !important; overflow:hidden !important; background-image:url('${bgImage}') !important; background-size:cover !important; background-position:center !important; background-repeat:no-repeat !important;">
        <div style="position:absolute !important; top:0 !important; right:0 !important; width:42mm !important; height:30mm !important; background:linear-gradient(225deg, rgba(11,7,54,0.5) 0%, rgba(11,7,54,0) 72%) !important;"></div>
        <div style="position:absolute !important; top:6mm !important; right:7mm !important; z-index:10 !important;">
          <img src="${OiaLogo}" style="${offerLogoCss(15)}" />
        </div>
      </div>
    </div>
    ${createFooter()}
  </div>
  `;
};

/** Pick a gold line icon for project amenities by name. */
const amenityOfferIcon = (name) => {
  const n = String(name || '').toLowerCase();
  if (/play|kids|child|park|garden|green/.test(n)) return OFFER_ICON_PATHS.trees;
  if (/masjid|mosque|pray/.test(n)) return OFFER_ICON_PATHS.building;
  if (/school|educat|university|college/.test(n)) return OFFER_ICON_PATHS.star;
  if (/sport|tennis|court|gym|fitness|pool/.test(n)) return OFFER_ICON_PATHS.star;
  if (/restaurant|dining|cafe|food|bowl/.test(n)) return OFFER_ICON_PATHS.star;
  if (/market|shop|retail|mall|store|supermarket/.test(n)) return OFFER_ICON_PATHS.star;
  if (/sea|water|beach|marina|lagoon/.test(n)) return OFFER_ICON_PATHS.waves;
  if (/parking|car|garage/.test(n)) return OFFER_ICON_PATHS.car;
  return offerFeatureIcon(name);
};

const createSlide3 = () => {
  // Figma Amenities & Features: photo LEFT, white panel RIGHT, 3-col gold icon grid.
  const project = property.value?.project;
  const features = Array.isArray(project?.features)
    ? project.features
      .map((f) => ({
        name: f?.name || f?.title || f,
        image: f?.img || f?.icon || null,
      }))
      .filter((f) => f.name)
    : [];
  // HTML slide is the source of truth — skip the old jsPDF list overlay.
  amenitiesSlideModel = null;
  const projectImage = getProjectImageBySlot(4);
  const heading = makeOfferSectionHeadingImg('AMENITIES & FEATURES', { fontMm: 3.3, marginBottomMm: 0 });
  const cells = features.slice(0, 12).map((feature) => {
    const imageUrl = feature.image ? getImageUrl(feature.image) : null;
    const icon = imageUrl
      ? `<img src="${pdfImg(imageUrl)}" alt="" style="width:9mm !important; height:9mm !important; object-fit:contain !important; display:block !important; margin:0 auto 2.5mm auto !important;" />`
      : `<div style="display:flex !important; justify-content:center !important; margin:0 0 2.5mm 0 !important;">${offerIcon(amenityOfferIcon(feature.name), { color: OFFER_GOLD, size: 8 })}</div>`;
    return `
      <td style="width:33.33% !important; vertical-align:top !important; text-align:center !important; padding:3.5mm 2mm !important; border:none !important; box-sizing:border-box !important;">
        ${icon}
        <div style="color:#0B0736 !important; font-size:2.4mm !important; font-weight:500 !important; line-height:1.25 !important; font-family:Arial, Helvetica, sans-serif !important;">${feature.name}</div>
      </td>`;
  });
  while (cells.length % 3 !== 0) {
    cells.push(`<td style="width:33.33% !important; border:none !important; padding:3.5mm 2mm !important;"></td>`);
  }
  const rows = [];
  for (let i = 0; i < cells.length; i += 3) {
    rows.push(`<tr>${cells[i]}${cells[i + 1]}${cells[i + 2]}</tr>`);
  }

  return `
  <div id="amenities-features-slide" style="width:210mm !important; height:148mm !important; padding:0 !important; margin:0 !important; box-sizing:border-box !important; position:relative !important; overflow:hidden !important; background:#ffffff !important; font-family:Arial, Helvetica, sans-serif !important;">
    <div style="position:absolute !important; top:0 !important; left:0 !important; width:100% !important; height:137mm !important; display:flex !important; flex-direction:row !important; box-sizing:border-box !important;">
      <div style="width:95mm !important; height:100% !important; position:relative !important; overflow:hidden !important; background-image:url('${projectImage}') !important; background-size:cover !important; background-position:center !important; background-repeat:no-repeat !important;"></div>
      <div style="flex:1 !important; height:100% !important; background:#ffffff !important; box-sizing:border-box !important; padding:10mm 8mm 8mm 9mm !important; display:flex !important; flex-direction:column !important;">
        <div style="display:flex !important; align-items:flex-start !important; justify-content:space-between !important; margin:0 0 8mm 0 !important; flex-shrink:0 !important;">
          <div>${heading}</div>
          <img src="${pnglogo}" alt="${offerCompanyName}" style="${offerLogoCss(15, ' height:auto !important;')}" />
        </div>
        <table style="width:100% !important; border-collapse:collapse !important; border-spacing:0 !important; table-layout:fixed !important;">
          ${rows.join('')}
        </table>
      </div>
    </div>
    ${createFooter()}
  </div>
  `;
};

const createSlide4 = () => {
  // Figma About the Project: white LEFT (title + name + about), photo RIGHT + white logo, navy footer.
  const project = property.value?.project;
  const projectTitle = String(project?.title || project?.name || '').toUpperCase();
  const projectAbout = project?.about || '';
  const projectImage = getProjectImageBySlot(3);
  const aboutLimited = limitText(projectAbout, 780);
  const aboutText = String(aboutLimited).replace(/\s+/g, ' ').trim();
  const heading = makeOfferSectionHeadingImg('ABOUT THE PROJECT', { fontMm: 3.2, marginBottomMm: 0 });
  const titleSize = projectTitle.length > 22 ? '5.2mm' : projectTitle.length > 14 ? '6.2mm' : '7mm';

  return `
  <div style="width:210mm !important; height:148mm !important; padding:0 !important; margin:0 !important; box-sizing:border-box !important; position:relative !important; overflow:hidden !important; background:#ffffff !important; font-family:Arial, Helvetica, sans-serif !important;">
    <div style="position:absolute !important; top:0 !important; left:0 !important; width:100% !important; height:137mm !important; display:flex !important; flex-direction:row !important; box-sizing:border-box !important;">
      <div style="width:100mm !important; height:100% !important; background:#ffffff !important; box-sizing:border-box !important; padding:12mm 9mm 10mm 11mm !important; display:flex !important; flex-direction:column !important;">
        <div style="flex-shrink:0 !important; margin:0 0 8mm 0 !important;">${heading}</div>
        <div style="flex:1 !important; display:flex !important; flex-direction:column !important; justify-content:center !important; min-height:0 !important;">
          <div style="color:#0B0736 !important; font-size:${titleSize} !important; font-weight:700 !important; line-height:1.15 !important; text-transform:uppercase !important; margin:0 0 4mm 0 !important; font-family:Arial, Helvetica, sans-serif !important;">${projectTitle}</div>
          <div style="color:#3f3f46 !important; font-size:3mm !important; font-weight:400 !important; line-height:1.55 !important; font-family:Arial, Helvetica, sans-serif !important;">${aboutText}</div>
        </div>
      </div>
      <div style="flex:1 !important; height:100% !important; position:relative !important; overflow:hidden !important; background-image:url('${projectImage}') !important; background-size:cover !important; background-position:center !important; background-repeat:no-repeat !important;">
        <div style="position:absolute !important; top:6mm !important; right:7mm !important; z-index:10 !important;">
          <img src="${OiaLogo}" style="${offerLogoCss(15)}" />
        </div>
      </div>
    </div>
    ${createFooter()}
  </div>
  `;
};



const createSlide5 = () => {
  const floorPlans = property.value?.floor_plans || [];
  if (!floorPlans.length) return '';
  const floorPlan1 = pdfImg(getImageUrl(floorPlans[0].image_url));
  const floorPlan2 = floorPlans.length > 1 ? pdfImg(getImageUrl(floorPlans[1].image_url)) : null;

  return `
  <div style="width:210mm !important; height:148mm !important;  padding:0 !important; margin:0 !important; box-sizing:border-box !important; background:#fff !important; position:relative !important;">
    <div style="width:100% !important; height:137mm !important; padding:10mm 14mm 0 14mm !important; box-sizing:border-box !important; position:relative !important;">
      <div style="display:flex !important; justify-content:space-between !important; align-items:flex-start !important; margin-bottom:6mm !important;">
        <h1 style="color:#0B0736 !important;  font-size:6mm !important; font-weight:700 !important;  margin:0 !important; text-transform:uppercase !important;font-family: 'Montserrat', sans-serif !important;">Floor Plan</h1>
        <img src="${logo}" style="${offerLogoCss(18)}" />
      </div>
      <div style="display:flex !important; gap:6mm !important; height:95mm !important;">
        <div style="flex:1 !important; background-image:url('${floorPlan1}') !important; background-size:contain !important; background-position:center !important; background-repeat:no-repeat !important;"></div>
        ${floorPlan2 ? `
        <div style="flex:1 !important; background-image:url('${floorPlan2}') !important; background-size:contain !important; background-position:center !important; background-repeat:no-repeat !important;"></div>
        ` : ''}
      </div>
      <p style="position:absolute !important; left:14mm !important; right:14mm !important; bottom:4mm !important; width:auto !important; margin:0 !important; padding:0 !important; box-sizing:border-box !important; font-size:2.4mm !important; color:#9ca3af !important; line-height:1.45 !important; font-family:Arial, Helvetica, sans-serif !important;">Floor plans, sizes, dimensions, and layouts are approximate and for illustrative purposes only. Final details may vary and are subject to the developer's confirmation.</p>
    </div>
    ${createFooter()}
  </div>
  `;
};

const createSlide6 = () => {
  const images = property.value?.gallery_images || [];
  const img1 = images.length > 0 ? getImageUrl(images[0].image_url) : 'placeholder.png';
  const img2 = images.length > 1 ? getImageUrl(images[1].image_url) : 'placeholder.png';
  const img3 = images.length > 2 ? getImageUrl(images[2].image_url) : 'placeholder.png';

  return `
  <div style="width:210mm !important; height:148mm !important;  padding:0 !important; margin:0 !important; box-sizing:border-box !important; background:#fff !important; position:relative !important; display:flex !important; flex-direction:column !important;">
    <div style="width:100% !important; height:90% !important; padding:4mm !important; box-sizing:border-box !important; display:flex !important; gap:3mm !important; overflow:hidden !important;">
      <div style="flex:1 !important; height:100% !important; overflow:hidden !important; background-image:url('${img1}') !important; background-size:cover !important; background-position:center !important; background-repeat:no-repeat !important;"></div>
      <div style="flex:1 !important; height:100% !important; overflow:hidden !important; background-image:url('${img2}') !important; background-size:cover !important; background-position:center !important; background-repeat:no-repeat !important;"></div>
      <div style="flex:1 !important; height:100% !important; overflow:hidden !important; position:relative !important; background-image:url('${img3}') !important; background-size:cover !important; background-position:center !important; background-repeat:no-repeat !important;">
        <div style="position:absolute !important; top:5mm !important; right:5mm !important;">
          <img src="${OiaLogo}" style="${offerLogoCss(15)}" />
        </div>
      </div>
    </div>
    ${createFooter()}
  </div>
  `;
};


 

const createSlide7 = () => {
  const images = property.value?.gallery_images || [];
  const img1 = images.length > 3 ? getImageUrl(images[3].image_url) : 'placeholder.png';
  const img2 = images.length > 4 ? getImageUrl(images[4].image_url) : 'placeholder.png';
  const img3 = images.length > 5 ? getImageUrl(images[5].image_url) : 'placeholder.png';

  return `
  <div style="width:210mm !important; height:148mm !important;  padding:0 !important; margin:0 !important; box-sizing:border-box !important; background:#fff !important; position:relative !important; display:flex !important; flex-direction:column !important;">
    <div style="width:100% !important; height:90% !important; padding:4mm !important; box-sizing:border-box !important; display:flex !important; gap:3mm !important; overflow:hidden !important;">
      <div style="flex:1 !important; height:100% !important; overflow:hidden !important; background-image:url('${img1}') !important; background-size:cover !important; background-position:center !important; background-repeat:no-repeat !important;"></div>
      <div style="flex:1 !important; height:100% !important; overflow:hidden !important; background-image:url('${img2}') !important; background-size:cover !important; background-position:center !important; background-repeat:no-repeat !important;"></div>
      <div style="flex:1 !important; height:100% !important; overflow:hidden !important; position:relative !important; background-image:url('${img3}') !important; background-size:cover !important; background-position:center !important; background-repeat:no-repeat !important;">
        <div style="position:absolute !important; top:5mm !important; right:5mm !important;">
          <img src="${OiaLogo}" style="${offerLogoCss(15)}" />
        </div>
      </div>
    </div>
    ${createFooter()}
  </div>
  `;
};


const formatOfferDate = (value) => {
  const d = value ? new Date(value) : new Date();
  const safe = Number.isNaN(d.getTime()) ? new Date() : d;
  return safe.toLocaleDateString('en-GB', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    timeZone: 'Asia/Dubai',
  });
};

/** Normalise a displayed phone into a dialable tel: target (+digits). */
const offerTelHref = (phone) => {
  let digits = String(phone || '').replace(/[^\d+]/g, '');
  if (!digits) return '';
  if (!digits.startsWith('+')) digits = `+${digits.replace(/^0+/, '')}`;
  return digits;
};

let offerThankYouTel = '';
let offerThankYouPhone = '';

/** One image: gold call icon + phone on the same baseline (under the name). */
const makeThankYouPhoneImg = (phone) => {
  const px = OFFER_COVER_PX;
  const fontPx = 3.4 * px;
  const iconSize = 3.2 * px;
  const gap = 2.4 * px;
  const padY = 0.8 * px;
  const canvas = document.createElement('canvas');
  const ctx = canvas.getContext('2d');
  ctx.font = `400 ${fontPx}px Arial, Helvetica, sans-serif`;
  const textW = Math.ceil(ctx.measureText(String(phone)).width);
  const w = Math.ceil(iconSize + gap + textW + 2);
  const h = Math.ceil(Math.max(iconSize, fontPx) + padY * 2);
  canvas.width = w;
  canvas.height = h;

  // Gold handset centred with the digits (same Path2D as other offer icons)
  const iy = (h - iconSize) / 2;
  ctx.save();
  ctx.translate(0, iy);
  const s = iconSize / 24;
  ctx.scale(s, s);
  ctx.strokeStyle = OFFER_GOLD;
  ctx.lineWidth = 1.7;
  ctx.lineCap = 'round';
  ctx.lineJoin = 'round';
  try {
    ctx.stroke(new Path2D('M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z'));
  } catch {
    ctx.strokeRect(4, 4, 16, 16);
  }
  ctx.restore();

  ctx.font = `400 ${fontPx}px Arial, Helvetica, sans-serif`;
  ctx.fillStyle = '#ffffff';
  ctx.textBaseline = 'middle';
  ctx.fillText(String(phone), iconSize + gap, h / 2);

  const wMm = w / px;
  const hMm = h / px;
  const src = canvas.toDataURL('image/png');
  canvas.width = 0;
  canvas.height = 0;
  return `<img id="offer-thank-you-call" src="${src}" alt="${String(phone).replace(/"/g, '&quot;')}" style="width:${wMm.toFixed(2)}mm !important; height:${hMm.toFixed(2)}mm !important; display:block !important; margin:4.5mm 0 0 0 !important;" />`;
};

const createSlide9 = (currentUser) => {
  // Figma thank-you: Contact → name → phone (under name). Phone is one raster image so it never overlaps.
  const name = String(currentUser?.name || '').toUpperCase();
  const phone = String(currentUser?.phone || '').trim();
  offerThankYouPhone = phone;
  offerThankYouTel = offerTelHref(phone);
  const dateLabel = offerDateLabel || formatOfferDate();
  const phoneRow = phone ? makeThankYouPhoneImg(phone) : '';

  return `
  <div id="thank-you-slide" style="width:210mm !important; height:148mm !important; padding:0 !important; margin:0 !important; box-sizing:border-box !important; position:relative !important; overflow:hidden !important; font-family:Arial, Helvetica, sans-serif !important;" data-offer-tel="${offerThankYouTel}">
    <div style="position:absolute !important; top:0 !important; left:0 !important; width:100% !important; height:100% !important; background-image:url('${LastSlide_bg}') !important; background-size:cover !important; background-position:center !important; background-repeat:no-repeat !important;"></div>
    <div style="position:absolute !important; top:0 !important; left:0 !important; width:100% !important; height:100% !important; background:rgba(11,7,54,0.62) !important;"></div>
    <div style="position:absolute !important; top:7mm !important; right:8mm !important; z-index:10 !important;">
      <img src="${OiaLogo}" style="${offerLogoCss(15)}" />
    </div>
    <div style="position:absolute !important; top:0 !important; left:0 !important; width:100% !important; height:137mm !important; z-index:5 !important; box-sizing:border-box !important; display:flex !important; align-items:center !important; justify-content:center !important;">
      <div style="color:#ffffff !important; font-size:11mm !important; font-weight:700 !important; letter-spacing:0.8mm !important; text-transform:uppercase !important; line-height:1 !important; font-family:Arial, Helvetica, sans-serif !important;">THANK YOU !</div>
      <div style="position:absolute !important; left:10mm !important; bottom:6mm !important; color:#ffffff !important; font-size:3mm !important; font-weight:400 !important; font-family:Arial, Helvetica, sans-serif !important;">${dateLabel}</div>
      <div style="position:absolute !important; right:10mm !important; bottom:6mm !important; text-align:left !important;">
        <div style="color:rgba(255,255,255,0.75) !important; font-size:2.8mm !important; font-weight:400 !important; margin:0 0 1.8mm 0 !important; font-family:Arial, Helvetica, sans-serif !important;">Contact</div>
        <div style="color:#ffffff !important; font-size:4.2mm !important; font-weight:700 !important; text-transform:uppercase !important; margin:0 0 1mm 0 !important; letter-spacing:0.15mm !important; font-family:Arial, Helvetica, sans-serif !important; line-height:1.25 !important; padding:0 !important;">${name}</div>
        ${phoneRow}
      </div>
    </div>
    ${createFooter()}
  </div>
  `;
};

/** Add a tappable tel: hit-area over the phone image (do NOT redraw the phone). */
const paintThankYouCallLink = async (pdf, container) => {
  const tel = offerThankYouTel || offerTelHref(offerThankYouPhone);
  if (!tel) return;

  const slide = container?.querySelector?.('#thank-you-slide');
  const phoneImg = slide?.querySelector?.('#offer-thank-you-call');
  const pageIndex = [...(container?.children || [])].findIndex((el) => el.id === 'thank-you-slide');
  const page = pageIndex >= 0 ? pageIndex + 1 : pdf.internal.getNumberOfPages();
  if (page < 1 || page > pdf.internal.getNumberOfPages()) return;
  pdf.setPage(page);

  let x = 150;
  let y = 125;
  let w = 50;
  let h = 8;

  if (phoneImg) {
    const holder = document.createElement('div');
    holder.style.cssText = 'position:fixed;left:0;top:0;width:210mm;height:148mm;visibility:hidden;pointer-events:none;z-index:-1;';
    const clone = slide.cloneNode(true);
    holder.appendChild(clone);
    document.body.appendChild(holder);
    const slideRect = clone.getBoundingClientRect();
    const rowRect = clone.querySelector('#offer-thank-you-call')?.getBoundingClientRect();
    document.body.removeChild(holder);
    if (slideRect.width && rowRect?.width) {
      const pxToMm = 210 / slideRect.width;
      x = Math.max(0, (rowRect.left - slideRect.left) * pxToMm - 1);
      y = Math.max(0, (rowRect.top - slideRect.top) * pxToMm - 1);
      w = Math.min(210 - x, rowRect.width * pxToMm + 2);
      h = Math.min(148 - y, Math.max(rowRect.height * pxToMm + 2, 7));
    }
  }

  try {
    pdf.link(x, y, w, h, { url: `tel:${tel}` });
  } catch (err) {
    console.warn('Could not add thank-you call link:', err);
  }
};

 


// Helper function to format text
const limitText = (text = '', max = 900) => {
  if (!text) return '';
  return text.length > max
    ? text.slice(0, max) + '...'
    : text;
};

const formatTextForPDF = (text) => {
  if (!text) return '';
  return text.replace(/\n/g, '<br>');
};

let paymentSlideModel = null;
let amenitiesSlideModel = null;
let coverBadgeLabel = '';

const paintCoverBadge = (pdf, container) => {
  if (!coverBadgeLabel) return;
  const slides = [...container.children];
  const pageIndex = slides.findIndex((el) => el.id === 'cover-slide');
  if (pageIndex < 0 || pageIndex + 1 > pdf.internal.getNumberOfPages()) return;
  const card = slides[pageIndex].querySelector('#cover-offer-card');
  if (!card) return;

  const holder = document.createElement('div');
  holder.style.cssText = 'position:fixed;left:0;top:0;width:210mm;height:148mm;opacity:0;pointer-events:none;z-index:-1;';
  holder.appendChild(slides[pageIndex].cloneNode(true));
  document.body.appendChild(holder);
  const cloneSlide = holder.firstElementChild;
  const cloneCard = cloneSlide.querySelector('#cover-offer-card');
  const slideRect = cloneSlide.getBoundingClientRect();
  const cardRect = cloneCard.getBoundingClientRect();
  document.body.removeChild(holder);
  if (!slideRect.width || !cardRect.height) return;

  const pxToMm = 210 / slideRect.width;
  const cardLeft = (cardRect.left - slideRect.left) * pxToMm;
  const cardTop = (cardRect.top - slideRect.top) * pxToMm;
  pdf.setPage(pageIndex + 1);
  pdf.setFont('helvetica', 'bold');
  pdf.setFontSize(9);
  const badgeH = 7.2;
  const badgeW = Math.max(pdf.getTextWidth(coverBadgeLabel) + 10, 28);
  const badgeX = cardLeft + 8;
  const badgeY = cardTop - (badgeH / 2);
  pdf.setFillColor(1, 6, 45);
  pdf.roundedRect(badgeX, badgeY, badgeW, badgeH, 1.6, 1.6, 'F');
  pdf.setTextColor(255, 255, 255);
  pdf.text(coverBadgeLabel, badgeX + badgeW / 2, badgeY + badgeH / 2, { align: 'center', baseline: 'middle' });
};

const loadPdfImage = (src) => new Promise((resolve) => {
  if (!src) return resolve(null);
  let settled = false;
  const finish = (value) => {
    if (settled) return;
    settled = true;
    resolve(value);
  };
  const timer = setTimeout(() => finish(null), 6000);
  const img = new Image();
  img.crossOrigin = 'anonymous';
  img.onload = () => {
    clearTimeout(timer);
    try {
      const canvas = document.createElement('canvas');
      canvas.width = img.naturalWidth || img.width || 64;
      canvas.height = img.naturalHeight || img.height || 64;
      canvas.getContext('2d').drawImage(img, 0, 0);
      finish(canvas.toDataURL('image/png'));
    } catch {
      finish(null);
    }
  };
  img.onerror = () => {
    clearTimeout(timer);
    finish(null);
  };
  img.src = src;
});

const paintAmenitiesPage = async () => {
  // Amenities & Features is fully drawn in createSlide3 (Figma HTML) — no jsPDF overlay.
};

const loadPdfLogo = () => new Promise((resolve) => {
  let settled = false;
  const finish = (value) => {
    if (settled) return;
    settled = true;
    resolve(value);
  };
  const timer = setTimeout(() => finish(null), 6000);
  const img = new Image();
  img.onload = () => {
    clearTimeout(timer);
    try {
      const canvas = document.createElement('canvas');
      canvas.width = img.naturalWidth || img.width;
      canvas.height = img.naturalHeight || img.height;
      canvas.getContext('2d').drawImage(img, 0, 0);
      finish(canvas.toDataURL('image/png'));
    } catch {
      finish(null);
    }
  };
  img.onerror = () => {
    clearTimeout(timer);
    finish(null);
  };
  img.src = pnglogo;
});

// ≤7 rows → installments + Other Costs on one page.
// 8–12 rows → all installments on page 1; Other Costs alone on page 2.
// >12 rows → first 12 on page 1; remaining + Other Costs on page 2.
const PAYMENT_INSTALLMENT_WITH_COSTS_MAX = 7;
const PAYMENT_INSTALLMENT_PAGE1_MAX = 12;

const paintPaymentDetailsPage = async (pdf, container) => {
  const model = paymentSlideModel;
  if (!model?.pages?.length) return;
  const slides = [...container.children];
  const logo = await loadPdfLogo();

  // Figma palette (Create Offer → Payment Details)
  const navy = [1, 16, 66];          // #011042 Primary Blue
  const ink = [7, 27, 61];           // #071B3D body text
  const muted = [120, 120, 120];
  const gold = [200, 157, 110];      // #C89D6E
  const goldSoft = [236, 221, 204];  // ≈ #ECDDCC
  const goldSoftHero = [228, 206, 180];
  const cream = [249, 246, 242];
  const footerH = 12;
  const contentBottom = 148 - footerH;
  const margin = 8;
  const innerW = 210 - margin * 2;
  const DESIGN_TABLE_W_PX = 158 + 148 + 153 + 153 + 152;
  const DESIGN_ROW_H_PX = 26;
  const pxToMm = innerW / DESIGN_TABLE_W_PX;

  const write = (text, x, y, w, h, opts = {}) => {
    const value = String(text ?? '');
    if (!value) return;
    pdf.setFont('helvetica', opts.bold ? 'bold' : 'normal');
    pdf.setFontSize(opts.size || 7);
    pdf.setTextColor(...(opts.color || ink));
    const align = opts.align || 'center';
    const textX = align === 'left' ? x : align === 'right' ? x + w : x + w / 2;
    pdf.text(value, textX, y + h / 2, { align, baseline: 'middle' });
  };
  const badgeFill = (status) => {
    if (status === 'Paid') return { bg: [220, 242, 228], fg: navy };
    if (status === 'Due on transfer') return { bg: [224, 242, 254], fg: navy };
    if (status === 'Selling below original price') return { bg: [254, 226, 226], fg: navy };
    return { bg: [232, 214, 190], fg: navy };
  };

  const paintChrome = () => {
    pdf.setFillColor(255, 255, 255);
    pdf.rect(0, 0, 210, 148, 'F');
    pdf.setFont('helvetica', 'bold');
    pdf.setFontSize(12);
    pdf.setTextColor(...navy);
    pdf.text('PAYMENT DETAILS', 8, 9, { baseline: 'middle' });
    pdf.setFillColor(...gold);
    pdf.roundedRect(8, 12.2, 18, 1.1, 0.4, 0.4, 'F');
    if (logo) {
      addOfferLogo(pdf, logo, 186, 3.5, 16, 11);
    }
  };

  const paintFooter = () => {
    pdf.setFont('helvetica', 'italic');
    pdf.setFontSize(5.8);
    pdf.setTextColor(...muted);
    const note =
      "Please note that all fees mentioned are indicative and may change based on the developer's policy, government authority requirements, or applicable regulations at the time of purchase.";
    const noteLines = pdf.splitTextToSize(note, innerW);
    const noteY = contentBottom - 3.5 - (noteLines.length - 1) * 2.4;
    pdf.text(noteLines, margin, noteY);

    pdf.setFillColor(...navy);
    pdf.rect(0, contentBottom, 210, footerH, 'F');
    pdf.setFillColor(...gold);
    pdf.rect(0, contentBottom, 210, 0.55, 'F');
    pdf.setFillColor(...gold);
    pdf.rect(margin, contentBottom + 3.4, 0.7, footerH - 6.6, 'F');
    pdf.setFont('helvetica', 'normal');
    pdf.setFontSize(7.5);
    pdf.setTextColor(255, 255, 255);
    pdf.text(offerCompanyName, margin + 3.5, contentBottom + footerH / 2 + 0.6, { baseline: 'middle' });
    pdf.text('Powered by Altcrm', 210 - margin, contentBottom + footerH / 2 + 0.6, {
      align: 'right',
      baseline: 'middle',
    });
  };

  const paintOnePage = (page) => {
    paintChrome();
    let y = 16.5;

    if (page.showCards) {
      const cards = model.cards || [];
      const cardCount = Math.max(1, cards.length);
      const gap = 2.4;
      const cardW = (innerW - gap * (cardCount - 1)) / cardCount;
      const cardH = 14;
      const cardPadX = 3.2;
      cards.forEach((card, i) => {
        const x = margin + i * (cardW + gap);
        pdf.setFillColor(255, 255, 255);
        pdf.setDrawColor(...goldSoft);
        pdf.setLineWidth(0.22);
        pdf.roundedRect(x, y, cardW, cardH, 1.6, 1.6, 'FD');
        if (card.hero) {
          pdf.setFillColor(...goldSoftHero);
          pdf.rect(x + 0.6, y + cardH - 0.7, cardW - 1.2, 0.45, 'F');
        }
        write(card.label, x + cardPadX, y + 1.2, cardW - cardPadX * 2, 4.4, {
          size: 6, bold: false, color: navy, align: 'left',
        });
        write(card.value, x + cardPadX, y + 6.2, cardW - cardPadX * 2, 6.4, {
          size: 8, bold: true, color: card.negative ? [153, 27, 27] : navy, align: 'left',
        });
      });
      y += cardH + 4.5;
    }

    const drawTable = (title, headers, rows, totalCells) => {
      write(title, margin, y, innerW, 4, { size: 7.5, bold: true, color: navy, align: 'left' });
      y += 5;

      const cols = headers.map((h) => (h.px != null ? h.px * pxToMm : (h.w / headers.reduce((s, x) => s + (x.w || 0), 0)) * innerW));
      const rowH = DESIGN_ROW_H_PX * pxToMm;
      const headH = rowH;
      const cellPad = 1.5;
      const totalRows = rows.length + (totalCells ? 1 : 0);
      const bodyH = headH + totalRows * rowH;
      const tableTop = y;

      pdf.setFillColor(255, 255, 255);
      pdf.setDrawColor(...goldSoft);
      pdf.setLineWidth(0.22);
      pdf.roundedRect(margin, y, innerW, bodyH, 1.2, 1.2, 'FD');

      pdf.setFillColor(...cream);
      pdf.roundedRect(margin, y, innerW, headH, 1.2, 1.2, 'F');
      pdf.rect(margin, y + headH - 1.2, innerW, 1.2, 'F');

      const headerStartX = [];
      const isStatusHeader = (label) => /^status$/i.test(String(label || '').trim());
      {
        let hx = margin;
        headers.forEach((header, i) => {
          const label = String(header.label ?? '');
          pdf.setFont('helvetica', 'bold');
          pdf.setFontSize(7);
          const titleW = typeof pdf.getTextWidth === 'function' ? pdf.getTextWidth(label) : label.length * 1.6;
          const colInnerLeft = hx + cellPad;
          const colInnerW = cols[i] - cellPad * 2;
          headerStartX[i] = Math.max(colInnerLeft, hx + (cols[i] - titleW) / 2);
          write(label, colInnerLeft, y, colInnerW, headH, {
            size: 7, bold: true, color: navy, align: 'center',
          });
          hx += cols[i];
        });
      }
      y += headH;

      {
        let vx = margin;
        pdf.setDrawColor(...goldSoft);
        pdf.setLineWidth(0.18);
        for (let i = 0; i < cols.length - 1; i += 1) {
          vx += cols[i];
          pdf.line(vx, tableTop, vx, tableTop + bodyH);
        }
      }

      const paintRow = (cells, status, isTotal) => {
        if (isTotal) {
          pdf.setFillColor(...cream);
          pdf.rect(margin, y, innerW, rowH, 'F');
        }
        pdf.setDrawColor(...goldSoft);
        pdf.setLineWidth(0.18);
        pdf.line(margin, y + rowH, margin + innerW, y + rowH);

        let cx = margin;
        cells.forEach((cell, i) => {
          const valueStart = headerStartX[i] ?? (cx + cellPad);
          const valueW = Math.max(2, cx + cols[i] - cellPad - valueStart);
          const statusCol = isStatusHeader(headers[i]?.label) || (i === cells.length - 1 && status);
          if (statusCol && status) {
            const colors = badgeFill(status);
            const text = String(status);
            const badgeH = Math.min(rowH - 2.4, 5);
            const badgeW = Math.min(cols[i] - cellPad * 2, Math.max(16, text.length * 1.3 + 5));
            const bx = cx + (cols[i] - badgeW) / 2;
            const by = y + (rowH - badgeH) / 2;
            pdf.setFillColor(...colors.bg);
            pdf.roundedRect(bx, by, badgeW, badgeH, badgeH / 2, badgeH / 2, 'F');
            write(text, bx, by, badgeW, badgeH, { size: 6.2, bold: false, color: colors.fg });
          } else {
            write(cell, valueStart, y, valueW, rowH, {
              size: 6.5, bold: !!isTotal, color: navy, align: 'left',
            });
          }
          cx += cols[i];
        });
        y += rowH;
      };

      rows.forEach((row) => paintRow(row.cells, row.status, false));
      if (totalCells) paintRow(totalCells, null, true);
      y += 4;
    };

    if (page.showInstallments && page.installments?.length) {
      drawTable(
        'INSTALLMENT BREAKDOWN',
        [
          { label: 'Payment Type', px: 158 },
          { label: 'Percentage (%)', px: 148 },
          { label: 'Amount (AED)', px: 153 },
          { label: 'Date', px: 153 },
          { label: 'Status', px: 152 },
        ],
        page.installments,
        page.showInstallmentTotal
          ? ['Total', model.installmentPercentTotal, model.installmentTotal, '', '']
          : null
      );
    }

    if (page.showExpenses && model.expenses?.length) {
      drawTable(
        'OTHER COSTS',
        [
          { label: 'Fee Type', px: 158 },
          { label: 'Detail (%)', px: 148 },
          { label: 'Amount (AED)', px: 153 },
          { label: 'VAT (AED)', px: 153 },
          { label: 'Total (AED)', px: 152 },
        ],
        model.expenses,
        ['Total', '', ...model.expenseTotals]
      );
    }

    paintFooter();
  };

  for (const page of model.pages) {
    const pageIndex = slides.findIndex((el) => el.id === page.slideId);
    if (pageIndex < 0 || pageIndex + 1 > pdf.internal.getNumberOfPages()) continue;
    pdf.setPage(pageIndex + 1);
    paintOnePage(page);
  }
};

const createPaymentDetailsSlide = () => {
  const p = property.value || {};

  if (String(p.listing_status ?? '').trim().toLowerCase() === 'rent') {
    paymentSlideModel = null;
    return '';
  }

  const parseList = (raw) => {
    if (Array.isArray(raw)) return raw;
    if (typeof raw === 'string' && raw.trim() !== '') {
      try {
        const parsed = JSON.parse(raw);
        return Array.isArray(parsed) ? parsed : [];
      } catch {
        return [];
      }
    }
    return [];
  };

  const toNum = (v) => {
    if (v === null || v === undefined || v === '') return 0;
    const n = Number(String(v).replace(/[^0-9.-]/g, ''));
    return Number.isFinite(n) ? n : 0;
  };

  const installments = parseList(p.payment_breakdown);
  const expenses = parseList(p.assignment_expense_lines);
  const sellingPrice = toNum(p.price ?? p.selling_price);
  const rawOriginalPrice = toNum(p.original_price);
  const originalPrice = rawOriginalPrice || sellingPrice;
  const premium = sellingPrice - originalPrice;
  const nocFixedAmount = toNum(p.noc_fixed_amount);
  const nocPercentage = toNum(p.noc_percentage);
  const nocAmountFromPercentage = originalPrice > 0 ? (originalPrice * Math.max(0, Math.min(100, nocPercentage))) / 100 : 0;
  const nocPct = originalPrice > 0 ? Math.max(0, Math.min(100, (nocFixedAmount / originalPrice) * 100)) : 0;

  const completionStr = String(p.completion_status ?? '').trim().toLowerCase().replace(/_/g, ' ');
  const isUnderConstruction = completionStr === 'under construction' || completionStr === 'off plan';
  const hasInstallments = installments.length > 0;
  const hasOriginalPrice = rawOriginalPrice > 0;

  let planLabel = '';
  if (p.payment_plan) {
    let raw = p.payment_plan;
    if (typeof raw === 'string') {
      try { raw = JSON.parse(raw); } catch { /* keep string */ }
    }
    if (Array.isArray(raw)) planLabel = String(raw[0] || '');
    else if (raw && typeof raw === 'object') planLabel = String(raw.label || '');
    else planLabel = String(raw || '');
  }
  const planMatch = String(planLabel).match(/(\d+)\s*\/\s*(\d+)/);
  const initialPct = planMatch ? Math.max(0, Math.min(100, Number(planMatch[1]))) : 0;
  const handoverPct = Math.max(0, 100 - initialPct);
  const handoverAmount = originalPrice - (originalPrice * initialPct) / 100;

  const startOfDay = (v) => {
    const d = new Date(v);
    if (Number.isNaN(d.getTime())) return null;
    return new Date(d.getFullYear(), d.getMonth(), d.getDate()).getTime();
  };
  const today = startOfDay(new Date());
  const isPaid = (d) => {
    const t = startOfDay(d);
    return t !== null && today !== null && t <= today;
  };

  const installmentAmount = (entry) => {
    if (!entry) return 0;
    if (entry.type === 'percentage') {
      return (originalPrice * toNum(entry.value)) / 100;
    }
    return toNum(entry.value);
  };

  const scheduledAed = installments.reduce((s, e) => s + installmentAmount(e), 0);
  const paidAed = installments.reduce((s, e) => (isPaid(e?.date) ? s + installmentAmount(e) : s), 0);
  const nocRequired = (originalPrice * nocPct) / 100;
  const nocRemaining = Math.max(0, nocRequired - scheduledAed);
  const nocMet = nocPct <= 0 || scheduledAed >= nocRequired - 0.01;

  // ✅ NOC Percentage - يستخدم paidAed (المدفوع فقط) وليس scheduledAed
  const nocRequiredFromPercentage = nocAmountFromPercentage;
  // ✅ Remaining = المطلوب - المدفوع فقط
  const nocRemainingFromPercentage = Math.max(0, nocRequiredFromPercentage - paidAed);
  // ✅ NOC met = المدفوع فقط كافي لتغطية المطلوب
  const nocMetFromPercentage = nocPercentage <= 0 || paidAed >= nocRequiredFromPercentage - 0.01;

  const fmtAed = (v) =>
    new Intl.NumberFormat('en-AE', { style: 'currency', currency: 'AED', maximumFractionDigits: 0 }).format(toNum(v));
  // PDF design shows plain figures (currency lives in the column / card labels).
  const fmtNum = (v) =>
    new Intl.NumberFormat('en-AE', { maximumFractionDigits: 0 }).format(toNum(v));

  const fmtDate = (d) => {
    if (!d) return '—';
    const dt = new Date(d);
    if (Number.isNaN(dt.getTime())) return '—';
    return dt.toLocaleDateString('en-GB', { day: '2-digit', month: '2-digit', year: 'numeric' });
  };

  const badgeStyle = (status) => {
    // Text always Primary Blue (#011042); background varies by status.
    if (status === 'Paid') return 'background:#dcf2e4;color:#011042;';
    if (status === 'Due on transfer') return 'background:#e0f2fe;color:#011042;';
    if (status === 'Selling below original price') return 'background:#fee2e2;color:#011042;';
    return 'background:#C89D6E;color:#011042;';
  };

  const sorted = installments.slice().sort((a, b) => new Date(a?.date || 0) - new Date(b?.date || 0));
  const hasPremiumRow = (installments.length > 0 || originalPrice > 0 || sellingPrice > 0) && isUnderConstruction;
  const hasHandoverRow = Math.abs(handoverAmount) > 0.01;
  const breakdownRowCount = sorted.length + (hasPremiumRow ? 1 : 0) + (hasHandoverRow ? 1 : 0) + 1;

  const hasNoc = nocFixedAmount > 0;
  const hasNocPercentage = nocPercentage > 0 && nocAmountFromPercentage > 0;

  const expenseRowCount = expenses.length > 0 ? expenses.length + 1 : 0;
  const contentPressure = breakdownRowCount + expenseRowCount + (hasNoc ? 1 : 0);
  const font = 'font-family:Arial,Helvetica,sans-serif;';
  const thCell = `padding:2px 4px 6px;vertical-align:middle;text-align:center;background:transparent;border:none;`;
  const tdCell = `padding:6px 6px;vertical-align:middle;text-align:center;background:transparent;color:#1e293b;border:none;font-size:11px;line-height:14px;${font}`;
  const cellInner = (content) => content;
  const thPill = (label) =>
    `<span style="display:block;background:#0f1f3a;color:#ffffff;border-radius:999px;padding:6px 8px;font-size:10px;line-height:12px;font-weight:700;${font}">${label}</span>`;
  const tableStyle = `width:100%;border-collapse:separate;border-spacing:0;table-layout:fixed;background:#ffffff;${font}`;
  const sectionStyle = `width:100%;margin:0 0 8px 0;background:#ffffff;border-radius:12px;padding:8px 8px 4px;border:1px solid rgba(15,31,58,0.08);box-sizing:border-box;`;

  const makeBadge = (text, status) =>
    `<span style="display:inline-block;border-radius:999px;padding:4px 10px;font-size:10px;line-height:12px;font-weight:700;${font}${badgeStyle(status)}">${text}</span>`;

  let cumulative = 0;
  let percentTotal = 0;
  let hasPercent = false;
  const installmentRowsPaidArr = [];
  const installmentRowsNotPaidArr = [];
  const paidModels = [];
  const unpaidModels = [];

  sorted.forEach((entry) => {
    const amount = installmentAmount(entry);
    cumulative += amount;
    const paid = isPaid(entry?.date);
    let status = 'Upcoming';
    if (paid) status = 'Paid';
    else if (nocPct > 0 && cumulative <= nocRequired + 0.01) status = 'Due on transfer';
    const pct = originalPrice > 0 ? ((amount / originalPrice) * 100).toFixed(2) : '—';
    if (originalPrice > 0) {
      percentTotal += Number(pct);
      hasPercent = true;
    }
    const dateCell = paid ? '—' : fmtDate(entry?.date); // only show date if NOT paid
    const badge = makeBadge(status, status);
    const rowModel = { cells: ['Installment', `${pct}%`, fmtAed(amount), dateCell, ''], status };
    if (paid) paidModels.push(rowModel);
    else unpaidModels.push(rowModel);

    const rowHtml = `
      <tr>
        <td align="center" valign="middle" style="${tdCell}">${cellInner('Installment')}</td>
        <td align="center" valign="middle" style="${tdCell}">${cellInner(pct + '%')}</td>
        <td align="center" valign="middle" style="${tdCell}">${cellInner(fmtAed(amount))}</td>
        <td align="center" valign="middle" style="${tdCell}">${cellInner(dateCell)}</td>
        <td align="center" valign="middle" style="${tdCell}">${cellInner(badge)}</td>
      </tr>`;

    if (paid) installmentRowsPaidArr.push(rowHtml);
    else installmentRowsNotPaidArr.push(rowHtml);
  });

  const installmentRowsPaid = installmentRowsPaidArr.join('');
  const installmentRowsNotPaid = installmentRowsNotPaidArr.join('');

  const premiumStatus = premium < -0.01 ? 'Selling below original price' : 'Due on transfer';
  const premiumBadge = makeBadge(premiumStatus, premiumStatus);
  const premiumRow = hasPremiumRow
    ? `<tr style="background:#f8fafc;">
        <td align="center" valign="middle" style="${tdCell}">${cellInner('Premium')}</td>
        <td align="center" valign="middle" style="${tdCell}">${cellInner('—')}</td>
        <td align="center" valign="middle" style="${tdCell}${premium < 0 ? 'color:#b91c1c;' : ''}">${cellInner(fmtAed(premium))}</td>
        <td align="center" valign="middle" style="${tdCell}">${cellInner('—')}</td>
        <td align="center" valign="middle" style="${tdCell}">${cellInner(premiumBadge)}</td>
      </tr>`
    : '';

  const handoverStatus = isPaid(p.handover_date) ? 'Paid' : 'Upcoming';
  const handoverBadge = makeBadge(handoverStatus, handoverStatus);
  const handoverIsFull = handoverPct >= 100;
  if (hasHandoverRow && !handoverIsFull) {
    percentTotal += handoverPct;
    hasPercent = true;
  }
  const percentTotalDisplay = hasPercent ? `${percentTotal.toFixed(2)}%` : '—';
  const handoverRow = hasHandoverRow
    ? `<tr>
        <td align="center" valign="middle" style="${tdCell}">${cellInner(`Handover (${handoverPct.toFixed(0)}%)`)}</td>
        <td align="center" valign="middle" style="${tdCell}">${cellInner(handoverIsFull ? '—' : handoverPct.toFixed(2) + '%')}</td>
        <td align="center" valign="middle" style="${tdCell}">${cellInner(handoverIsFull ? '—' : fmtAed(handoverAmount))}</td>
        <td align="center" valign="middle" style="${tdCell}">${cellInner(fmtDate(p.handover_date))}</td>
        <td align="center" valign="middle" style="${tdCell}">${cellInner(handoverBadge)}</td>
      </tr>`
    : '';

  const totalAmount = (installments.reduce((s, e) => s + installmentAmount(e), 0))
    + (installments.length > 0 || originalPrice > 0 || sellingPrice > 0 ? premium : 0)
    + (Math.abs(handoverAmount) > 0.01 && !handoverIsFull ? handoverAmount : 0);

  const baseLabels = { op: 'OP', sp: 'SP', premium: 'premium' };
  const baseAmount = (b) => b === 'op' ? originalPrice : b === 'sp' ? sellingPrice : b === 'premium' ? premium : 0;

  const expLineAmount = (l) => {
    const calc = l?.calcType === 'fixed' ? 'fixed' : 'percentage';
    if (calc === 'percentage') return (baseAmount(l?.base) * toNum(l?.value)) / 100;
    return toNum(l?.value);
  };

  let expSubtotal = 0;
  let expVatTotal = 0;
  let expGrand = 0;

  const expenseRows = [];
  const expenseModels = [];

  if (hasNoc) {
    const nocAmount = nocFixedAmount;
    // Dubai NOC fees are quoted + 5% VAT.
    const nocVat = nocVatAmount(nocAmount, !!p.is_dubai);
    const nocVatCell = nocVat > 0 ? fmtAed(nocVat) : '—';
    const isFullyPaid = scheduledAed >= nocRequired - 0.01;
    const statusColor = isFullyPaid ? '#22c55e' : '#f59e0b';
    const nocValueBadge = `<span >${fmtAed(nocAmount + nocVat)}</span>`;

    expenseRows.push(`
      <tr>
        <td align="center" valign="middle" style="${tdCell}font-weight:500;background:#ffffff !important;">${cellInner('NOC Fees')}</td>
        <td align="center" valign="middle" style="${tdCell}color:#64748b;background:#ffffff !important;">${cellInner(fmtAed(nocAmount))}</td>
        <td align="center" valign="middle" style="${tdCell}background:#ffffff !important;">${cellInner(fmtAed(nocAmount))}</td>
        <td align="center" valign="middle" style="${tdCell}background:#ffffff !important;">${cellInner(nocVatCell)}</td>
        <td align="center" valign="middle" style="${tdCell}font-weight:600;background:#ffffff !important;">${cellInner(nocValueBadge)}</td>
      </tr>
    `);

    expSubtotal += nocAmount;
    expVatTotal += nocVat;
    expGrand += nocAmount + nocVat;
    expenseModels.push({ cells: ['NOC Fees', fmtAed(nocAmount), fmtAed(nocAmount), nocVatCell, fmtAed(nocAmount + nocVat)] });
  }

  // ✅ إضافة باقي التكاليف
  expenses.forEach((l) => {
    const amt = expLineAmount(l);
    const isAgencyFee = l?.label === 'Agency Fees';
    const vat = (isAgencyFee && l?.vatEnabled) ? amt * 0.05 : 0;
    const total = amt + vat;
    expSubtotal += amt;
    expVatTotal += vat;
    expGrand += total;
    const calc = l?.calcType === 'fixed' ? 'fixed' : 'percentage';
    const detail = calc === 'percentage'
      ? `${toNum(l?.value)}%`
      : fmtAed(toNum(l?.value));
    expenseModels.push({
      cells: [l?.label || '—', detail, fmtAed(amt), vat > 0 ? fmtAed(vat) : '—', fmtAed(total)],
    });
    expenseRows.push(`
      <tr>
        <td align="center" valign="middle" style="${tdCell}background:#ffffff !important;">${cellInner(l?.label || '—')}</td>
        <td align="center" valign="middle" style="${tdCell}color:#64748b;background:#ffffff !important;">${cellInner(detail)}</td>
        <td align="center" valign="middle" style="${tdCell}background:#ffffff !important;">${cellInner(fmtAed(amt))}</td>
        <td align="center" valign="middle" style="${tdCell}background:#ffffff !important;">${cellInner(vat > 0 ? fmtAed(vat) : '—')}</td>
        <td align="center" valign="middle" style="${tdCell}font-weight:600;background:#ffffff !important;">${cellInner(fmtAed(total))}</td>
      </tr>
    `);
  });

  const expenseRowsHtml = expenseRows.join('');

  const sectionTitle = `display:block;margin:0 0 6px 2px;font-size:11px;line-height:14px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#64748b;${font}`;
  const cardLabel = `display:block;margin:0 0 4px 0;font-size:11px;line-height:14px;font-weight:600;${font}`;
  const cardValue = `display:block;margin:0;font-size:13px;line-height:16px;font-weight:700;${font}`;
  const cardBox = `width:25%;box-sizing:border-box;padding:10px 12px;vertical-align:middle;border-radius:10px;`;

  const expensesBlock = (expenseRows.length > 0) ? `
    <div style="${sectionStyle}margin-top:8px;">
      <div style="${sectionTitle}">Other costs</div>
      <table style="${tableStyle}">
        <thead>
          <tr>
            <th style="${thCell}width:22%;">${thPill('Label')}</th>
            <th style="${thCell}width:20%;">${thPill('Detail')}</th>
            <th style="${thCell}width:20%;">${thPill('Amount')}</th>
            <th style="${thCell}width:16%;">${thPill('VAT')}</th>
            <th style="${thCell}width:22%;">${thPill('Total')}</th>
          </tr>
        </thead>
        <tbody>
          ${expenseRowsHtml}
          <tr style="background:#f1f5f9;">
            <td colspan="2" style="${tdCell}font-weight:700;">${cellInner('Total')}</td>
            <td style="${tdCell}font-weight:700;">${cellInner(fmtAed(expSubtotal))}</td>
            <td style="${tdCell}font-weight:700;">${cellInner(fmtAed(expVatTotal))}</td>
            <td style="${tdCell}font-weight:700;">${cellInner(fmtAed(expGrand))}</td>
          </tr>
        </tbody>
      </table>
    </div>
  ` : '';

  const installmentTable = (installmentRowsPaid || installmentRowsNotPaid || premiumRow || handoverRow) && hasInstallments ? `
    <div style="${sectionStyle}">
      <div style="${sectionTitle}">Installment breakdown</div>
      <table style="${tableStyle}">
        <thead>
          <tr>
            <th style="${thCell}width:22%;">${thPill('Payment type')}</th>
            <th style="${thCell}width:16%;">${thPill('Percentage')}</th>
            <th style="${thCell}width:22%;">${thPill('Amount')}</th>
            <th style="${thCell}width:16%;">${thPill('Date')}</th>
            <th style="${thCell}width:24%;">${thPill('Status')}</th>
          </tr>
        </thead>
        <tbody>
          ${installmentRowsPaid}
          ${premiumRow}
          ${installmentRowsNotPaid}
          ${handoverRow}
          <tr style="background:#f1f5f9;">
            <td style="${tdCell}font-weight:700;">${cellInner('Total')}</td>
            <td style="${tdCell}font-weight:700;">${cellInner(percentTotalDisplay)}</td>
            <td style="${tdCell}font-weight:700;">${cellInner(fmtAed(totalAmount))}</td>
            <td colspan="2" style="${tdCell}"></td>
          </tr>
        </tbody>
      </table>
    </div>
  ` : '';

  const nocPercentageStrip = hasNocPercentage ? `
    <table style="${tableStyle}margin:0 0 8px 0;page-break-inside:avoid;background:#f0f9ff;">
      <tbody>
        <tr>
          <td style="${tdCell}text-align:left;background:#f0f9ff;border-bottom:none;">NOC required <strong>${fmtAed(nocRequiredFromPercentage)}</strong> <span style="color:#64748b;">(${nocPercentage}% of OP)</span></td>
          <td style="${tdCell}background:#f0f9ff;border-bottom:none;">Paid <strong>${fmtAed(paidAed)}</strong></td>
          <td style="${tdCell}background:#f0f9ff;border-bottom:none;">Remaining <strong>${fmtAed(nocRemainingFromPercentage)}</strong></td>
          <td style="${tdCell}background:#f0f9ff;border-bottom:none;">${makeBadge(nocMetFromPercentage ? 'NOC met' : 'Below NOC', nocMetFromPercentage ? 'Paid' : 'Upcoming')}</td>
        </tr>
      </tbody>
    </table>
  ` : '';

  const noteBlock = `
    <div style="margin:2px 4px 0;font-size:9px;line-height:12px;color:#64748b;${font}">
      Please note that all fees mentioned are indicative and may change based on the developer's policy, government authority requirements, or applicable regulations at the time of purchase.
    </div>
  `;

  // Nothing worth a whole slide: no installment breakdown, no NOC/other costs, and the
  // selling price matches the original price (no premium to call out either).
  const hasAnyTableData = hasInstallments || expenseModels.length > 0;
  const pricesEqual = Math.abs(premium) < 0.01;
  if (!hasAnyTableData && pricesEqual) {
    paymentSlideModel = null;
    return '';
  }

  // Re-derive clean PDF cell values from source amounts (plain numbers, no AED prefix).
  const toPdfInstallmentModels = (models, amountsByIndex) =>
    models.map((row, i) => {
      const amount = amountsByIndex?.[i];
      return {
        ...row,
        cells: [
          row.cells[0],
          row.cells[1],
          amount !== undefined ? fmtNum(amount) : String(row.cells[2]).replace(/^AED\s*/i, '').trim(),
          row.cells[3],
          row.cells[4],
        ],
      };
    });

  const paidAmounts = [];
  const unpaidAmounts = [];
  sorted.forEach((entry) => {
    const amount = installmentAmount(entry);
    if (isPaid(entry?.date)) paidAmounts.push(amount);
    else unpaidAmounts.push(amount);
  });

  const allInstallments = [
    ...toPdfInstallmentModels(paidModels, paidAmounts),
    ...(hasPremiumRow ? [{ cells: ['Premium', '—', fmtNum(premium), '—', ''], status: premiumStatus, negative: premium < 0 }] : []),
    ...toPdfInstallmentModels(unpaidModels, unpaidAmounts),
    ...(hasHandoverRow ? [{
      cells: [
        `Handover (${handoverPct.toFixed(0)}%)`,
        handoverIsFull ? '—' : `${handoverPct.toFixed(2)}%`,
        handoverIsFull ? '—' : fmtNum(handoverAmount),
        fmtDate(p.handover_date),
        '',
      ],
      status: handoverStatus,
    }] : []),
  ];
  const showInstallments = Boolean(installmentTable) && allInstallments.length > 0;
  const hasExpenses = expenseModels.length > 0;
  const expenseRowsPdf = expenseModels.map((row) => ({
    ...row,
    cells: row.cells.map((cell, i) => {
      if (i === 0 || i === 1) return cell;
      if (cell === '—' || cell === '') return cell;
      const n = toNum(String(cell).replace(/[^\d.-]/g, ''));
      return Number.isFinite(n) && String(cell).match(/\d/) ? fmtNum(n) : cell;
    }),
  }));

  // Page split:
  // - ≤7 rows → installments + Other Costs on one page
  // - 8–12 rows → all installments on page 1; Other Costs on page 2
  // - >12 rows → first 12 on page 1; remaining + Other Costs on page 2
  const pages = [];
  const installmentCount = allInstallments.length;
  if (showInstallments && installmentCount > PAYMENT_INSTALLMENT_PAGE1_MAX) {
    pages.push({
      slideId: 'payment-details-slide',
      showCards: true,
      showInstallments: true,
      installments: allInstallments.slice(0, PAYMENT_INSTALLMENT_PAGE1_MAX),
      showInstallmentTotal: false,
      showExpenses: false,
    });
    pages.push({
      slideId: 'payment-details-slide-2',
      showCards: false,
      showInstallments: true,
      installments: allInstallments.slice(PAYMENT_INSTALLMENT_PAGE1_MAX),
      showInstallmentTotal: true,
      showExpenses: hasExpenses,
    });
  } else if (showInstallments && installmentCount > PAYMENT_INSTALLMENT_WITH_COSTS_MAX) {
    pages.push({
      slideId: 'payment-details-slide',
      showCards: true,
      showInstallments: true,
      installments: allInstallments,
      showInstallmentTotal: true,
      showExpenses: false,
    });
    if (hasExpenses) {
      pages.push({
        slideId: 'payment-details-slide-2',
        showCards: false,
        showInstallments: false,
        installments: [],
        showInstallmentTotal: false,
        showExpenses: true,
      });
    }
  } else if (showInstallments) {
    pages.push({
      slideId: 'payment-details-slide',
      showCards: true,
      showInstallments: true,
      installments: allInstallments,
      showInstallmentTotal: true,
      showExpenses: hasExpenses,
    });
  } else {
    pages.push({
      slideId: 'payment-details-slide',
      showCards: true,
      showInstallments: false,
      installments: [],
      showInstallmentTotal: false,
      showExpenses: hasExpenses,
    });
  }

  paymentSlideModel = {
    cards: [
      { label: 'Selling Price (AED)', value: fmtNum(sellingPrice), hero: true },
      ...(isUnderConstruction ? [{ label: 'Original Price (AED)', value: fmtNum(originalPrice) }] : []),
      ...(planLabel ? [{ label: 'Payment Plan (%)', value: planLabel }] : []),
      ...(isUnderConstruction ? [{ label: 'Premium (AED)', value: fmtNum(premium), negative: premium < 0 }] : []),
      ...(hasNocPercentage ? [{ label: 'NOC (%)', value: `${nocPercentage}%` }] : []),
    ],
    installmentTotal: fmtNum(totalAmount),
    installmentPercentTotal: percentTotalDisplay,
    expenses: expenseRowsPdf,
    expenseTotals: [fmtNum(expSubtotal), fmtNum(expVatTotal), fmtNum(expGrand)],
    pages,
  };

  const emptySlide = (id) =>
    `<div id="${id}" style="width:210mm;height:148mm;margin:0;padding:0;overflow:hidden;background:#ffffff;page-break-inside:avoid;"></div>`;

  return pages.map((page) => emptySlide(page.slideId)).join('\n');
};

const createFooter = () => {
  // Pre-rasterised footer strip — avoids html2canvas clipping live text / thin accents.
  const src = getOfferFooterImgSrc();
  return `
  <div style="position:absolute !important; bottom:0 !important; left:0 !important; width:210mm !important; height:11mm !important; z-index:100 !important; overflow:hidden !important;">
    <img src="${src}" alt="" style="width:210mm !important; height:11mm !important; display:block !important; border:0 !important;" />
  </div>
  `;
};

const createFooter2 = () => createFooter();

const getMainImage = () => {
  if (property.value?.main_image) {
    return getImageUrl(property.value.main_image);
  } else if (property.value?.gallery_images && property.value.gallery_images.length > 0) {
    return getImageUrl(property.value.gallery_images[0].image_url);
  }
  return 'placeholder.png';
};

const getLocationIcon = () => {
  const svgString = `<svg width="328" height="44" viewBox="0 0 328 44" fill="none" xmlns="http://www.w3.org/2000/svg">
<path d="M34.68 17V5.80001H39.048C40.0293 5.80001 40.8667 5.95468 41.56 6.26401C42.2533 6.57335 42.7867 7.02135 43.16 7.60801C43.5333 8.19468 43.72 8.89335 43.72 9.70401C43.72 10.5147 43.5333 11.2133 43.16 11.8C42.7867 12.376 42.2533 12.824 41.56 13.144C40.8667 13.4533 40.0293 13.608 39.048 13.608H35.56L36.28 12.856V17H34.68ZM36.28 13.016L35.56 12.216H39C40.024 12.216 40.7973 11.9973 41.32 11.56C41.8533 11.1227 42.12 10.504 42.12 9.70401C42.12 8.90401 41.8533 8.28535 41.32 7.84801C40.7973 7.41068 40.024 7.19201 39 7.19201H35.56L36.28 6.39201V13.016ZM51.0325 17V15.208L50.9525 14.872V11.816C50.9525 11.1653 50.7605 10.664 50.3765 10.312C50.0032 9.94935 49.4378 9.76801 48.6805 9.76801C48.1792 9.76801 47.6885 9.85335 47.2085 10.024C46.7285 10.184 46.3232 10.4027 45.9925 10.68L45.3525 9.52801C45.7898 9.17601 46.3125 8.90935 46.9205 8.72801C47.5392 8.53601 48.1845 8.44001 48.8565 8.44001C50.0192 8.44001 50.9152 8.72268 51.5445 9.28801C52.1738 9.85335 52.4885 10.7173 52.4885 11.88V17H51.0325ZM48.2485 17.096C47.6192 17.096 47.0645 16.9893 46.5845 16.776C46.1152 16.5627 45.7525 16.2693 45.4965 15.896C45.2405 15.512 45.1125 15.08 45.1125 14.6C45.1125 14.1413 45.2192 13.7253 45.4325 13.352C45.6565 12.9787 46.0138 12.68 46.5045 12.456C47.0058 12.232 47.6778 12.12 48.5205 12.12H51.2085V13.224H48.5845C47.8165 13.224 47.2992 13.352 47.0325 13.608C46.7658 13.864 46.6325 14.1733 46.6325 14.536C46.6325 14.952 46.7978 15.288 47.1285 15.544C47.4592 15.7893 47.9178 15.912 48.5045 15.912C49.0805 15.912 49.5818 15.784 50.0085 15.528C50.4458 15.272 50.7605 14.8987 50.9525 14.408L51.2565 15.464C51.0538 15.9653 50.6965 16.3653 50.1845 16.664C49.6725 16.952 49.0272 17.096 48.2485 17.096ZM55.331 17V8.52001H56.803V10.824L56.659 10.248C56.8937 9.66135 57.2883 9.21335 57.843 8.90401C58.3977 8.59468 59.0803 8.44001 59.891 8.44001V9.92801C59.827 9.91735 59.763 9.91201 59.699 9.91201C59.6457 9.91201 59.5923 9.91201 59.539 9.91201C58.7177 9.91201 58.067 10.1573 57.587 10.648C57.107 11.1387 56.867 11.848 56.867 12.776V17H55.331ZM63.0321 14.952L63.0641 12.984L67.9441 8.52001H69.8001L66.0561 12.2L65.2241 12.904L63.0321 14.952ZM61.7841 17V5.12801H63.3201V17H61.7841ZM68.2641 17L64.9361 12.872L65.9281 11.64L70.1521 17H68.2641ZM79.3964 17L74.4684 5.80001H76.1964L80.7244 16.136H79.7324L84.2924 5.80001H85.8924L80.9804 17H79.3964ZM91.72 17V15.208L91.64 14.872V11.816C91.64 11.1653 91.448 10.664 91.064 10.312C90.6907 9.94935 90.1253 9.76801 89.368 9.76801C88.8667 9.76801 88.376 9.85335 87.896 10.024C87.416 10.184 87.0107 10.4027 86.68 10.68L86.04 9.52801C86.4773 9.17601 87 8.90935 87.608 8.72801C88.2267 8.53601 88.872 8.44001 89.544 8.44001C90.7067 8.44001 91.6027 8.72268 92.232 9.28801C92.8613 9.85335 93.176 10.7173 93.176 11.88V17H91.72ZM88.936 17.096C88.3067 17.096 87.752 16.9893 87.272 16.776C86.8027 16.5627 86.44 16.2693 86.184 15.896C85.928 15.512 85.8 15.08 85.8 14.6C85.8 14.1413 85.9067 13.7253 86.12 13.352C86.344 12.9787 86.7013 12.68 87.192 12.456C87.6933 12.232 88.3653 12.12 89.208 12.12H91.896V13.224H89.272C88.504 13.224 87.9867 13.352 87.72 13.608C87.4533 13.864 87.32 14.1733 87.32 14.536C87.32 14.952 87.4853 15.288 87.816 15.544C88.1467 15.7893 88.6053 15.912 89.192 15.912C89.768 15.912 90.2693 15.784 90.696 15.528C91.1333 15.272 91.448 14.8987 91.64 14.408L91.944 15.464C91.7413 15.9653 91.384 16.3653 90.872 16.664C90.36 16.952 89.7147 17.096 88.936 17.096ZM96.0185 17V5.12801H97.5545V17H96.0185ZM100.487 17V5.12801H102.023V17H100.487ZM108.732 17.096C107.825 17.096 107.025 16.9093 106.332 16.536C105.649 16.1627 105.116 15.6507 104.732 15C104.359 14.3493 104.172 13.6027 104.172 12.76C104.172 11.9173 104.353 11.1707 104.716 10.52C105.089 9.86935 105.596 9.36268 106.236 9.00001C106.887 8.62668 107.617 8.44001 108.428 8.44001C109.249 8.44001 109.975 8.62135 110.604 8.98401C111.233 9.34668 111.724 9.85868 112.076 10.52C112.439 11.1707 112.62 11.9333 112.62 12.808C112.62 12.872 112.615 12.9467 112.604 13.032C112.604 13.1173 112.599 13.1973 112.588 13.272H105.372V12.168H111.788L111.164 12.552C111.175 12.008 111.063 11.5227 110.828 11.096C110.593 10.6693 110.268 10.3387 109.852 10.104C109.447 9.85868 108.972 9.73601 108.428 9.73601C107.895 9.73601 107.42 9.85868 107.004 10.104C106.588 10.3387 106.263 10.6747 106.028 11.112C105.793 11.5387 105.676 12.0293 105.676 12.584V12.84C105.676 13.4053 105.804 13.912 106.06 14.36C106.327 14.7973 106.695 15.1387 107.164 15.384C107.633 15.6293 108.172 15.752 108.78 15.752C109.281 15.752 109.735 15.6667 110.14 15.496C110.556 15.3253 110.919 15.0693 111.228 14.728L112.076 15.72C111.692 16.168 111.212 16.5093 110.636 16.744C110.071 16.9787 109.436 17.096 108.732 17.096ZM114.965 20.2C114.559 20.2 114.165 20.1307 113.781 19.992C113.397 19.864 113.066 19.672 112.789 19.416L113.445 18.264C113.658 18.4667 113.893 18.6213 114.149 18.728C114.405 18.8347 114.677 18.888 114.965 18.888C115.338 18.888 115.647 18.792 115.893 18.6C116.138 18.408 116.367 18.0667 116.581 17.576L117.109 16.408L117.269 16.216L120.597 8.52001H122.101L117.989 17.848C117.743 18.4453 117.466 18.9147 117.157 19.256C116.858 19.5973 116.527 19.8373 116.165 19.976C115.802 20.1253 115.402 20.2 114.965 20.2ZM116.981 17.272L113.109 8.52001H114.709L118.005 16.072L116.981 17.272ZM122.395 19.368L123.195 16.136L123.403 17.064C123.094 17.064 122.832 16.968 122.619 16.776C122.416 16.584 122.315 16.3227 122.315 15.992C122.315 15.672 122.416 15.4107 122.619 15.208C122.832 15.0053 123.088 14.904 123.387 14.904C123.696 14.904 123.947 15.0107 124.139 15.224C124.331 15.4267 124.427 15.6827 124.427 15.992C124.427 16.0987 124.416 16.2053 124.395 16.312C124.384 16.408 124.358 16.5253 124.315 16.664C124.283 16.792 124.23 16.952 124.155 17.144L123.403 19.368H122.395ZM131.149 17V5.80001H135.517C136.498 5.80001 137.335 5.95468 138.029 6.26401C138.722 6.57335 139.255 7.02135 139.629 7.60801C140.002 8.19468 140.189 8.89335 140.189 9.70401C140.189 10.5147 140.002 11.2133 139.629 11.8C139.255 12.376 138.722 12.8187 138.029 13.128C137.335 13.4373 136.498 13.592 135.517 13.592H132.029L132.749 12.856V17H131.149ZM138.637 17L135.789 12.936H137.501L140.381 17H138.637ZM132.749 13.016L132.029 12.232H135.469C136.493 12.232 137.266 12.0133 137.789 11.576C138.322 11.128 138.589 10.504 138.589 9.70401C138.589 8.90401 138.322 8.28535 137.789 7.84801C137.266 7.41068 136.493 7.19201 135.469 7.19201H132.029L132.749 6.39201V13.016ZM146.326 17.096C145.419 17.096 144.619 16.9093 143.926 16.536C143.243 16.1627 142.71 15.6507 142.326 15C141.952 14.3493 141.766 13.6027 141.766 12.76C141.766 11.9173 141.947 11.1707 142.31 10.52C142.683 9.86935 143.19 9.36268 143.83 9.00001C144.48 8.62668 145.211 8.44001 146.022 8.44001C146.843 8.44001 147.568 8.62135 148.198 8.98401C148.827 9.34668 149.318 9.85868 149.67 10.52C150.032 11.1707 150.214 11.9333 150.214 12.808C150.214 12.872 150.208 12.9467 150.198 13.032C150.198 13.1173 150.192 13.1973 150.182 13.272H142.966V12.168H149.382L148.758 12.552C148.768 12.008 148.656 11.5227 148.422 11.096C148.187 10.6693 147.862 10.3387 147.446 10.104C147.04 9.85868 146.566 9.73601 146.022 9.73601C145.488 9.73601 145.014 9.85868 144.598 10.104C144.182 10.3387 143.856 10.6747 143.622 11.112C143.387 11.5387 143.27 12.0293 143.27 12.584V12.84C143.27 13.4053 143.398 13.912 143.654 14.36C143.92 14.7973 144.288 15.1387 144.758 15.384C145.227 15.6293 145.766 15.752 146.374 15.752C146.875 15.752 147.328 15.6667 147.734 15.496C148.15 15.3253 148.512 15.0693 148.822 14.728L149.67 15.72C149.286 16.168 148.806 16.5093 148.23 16.744C147.664 16.9787 147.03 17.096 146.326 17.096ZM156.123 17.096C155.216 17.096 154.416 16.9093 153.723 16.536C153.04 16.1627 152.507 15.6507 152.123 15C151.749 14.3493 151.563 13.6027 151.563 12.76C151.563 11.9173 151.744 11.1707 152.107 10.52C152.48 9.86935 152.987 9.36268 153.627 9.00001C154.277 8.62668 155.008 8.44001 155.819 8.44001C156.64 8.44001 157.365 8.62135 157.995 8.98401C158.624 9.34668 159.115 9.85868 159.467 10.52C159.829 11.1707 160.011 11.9333 160.011 12.808C160.011 12.872 160.005 12.9467 159.995 13.032C159.995 13.1173 159.989 13.1973 159.979 13.272H152.763V12.168H159.179L158.555 12.552C158.565 12.008 158.453 11.5227 158.219 11.096C157.984 10.6693 157.659 10.3387 157.243 10.104C156.837 9.85868 156.363 9.73601 155.819 9.73601C155.285 9.73601 154.811 9.85868 154.395 10.104C153.979 10.3387 153.653 10.6747 153.419 11.112C153.184 11.5387 153.067 12.0293 153.067 12.584V12.84C153.067 13.4053 153.195 13.912 153.451 14.36C153.717 14.7973 154.085 15.1387 154.555 15.384C155.024 15.6293 155.563 15.752 156.171 15.752C156.672 15.752 157.125 15.6667 157.531 15.496C157.947 15.3253 158.309 15.0693 158.619 14.728L159.467 15.72C159.083 16.168 158.603 16.5093 158.027 16.744C157.461 16.9787 156.827 17.096 156.123 17.096ZM172.752 8.44001C173.434 8.44001 174.037 8.57335 174.56 8.84001C175.082 9.10668 175.488 9.51201 175.776 10.056C176.074 10.6 176.224 11.288 176.224 12.12V17H174.688V12.296C174.688 11.4747 174.496 10.856 174.112 10.44C173.728 10.024 173.189 9.81601 172.496 9.81601C171.984 9.81601 171.536 9.92268 171.152 10.136C170.768 10.3493 170.469 10.664 170.256 11.08C170.053 11.496 169.952 12.0133 169.952 12.632V17H168.416V12.296C168.416 11.4747 168.224 10.856 167.84 10.44C167.466 10.024 166.928 9.81601 166.224 9.81601C165.722 9.81601 165.28 9.92268 164.896 10.136C164.512 10.3493 164.213 10.664 164 11.08C163.786 11.496 163.68 12.0133 163.68 12.632V17H162.144V8.52001H163.616V10.776L163.376 10.2C163.642 9.64535 164.053 9.21335 164.608 8.90401C165.162 8.59468 165.808 8.44001 166.544 8.44001C167.354 8.44001 168.053 8.64268 168.64 9.04801C169.226 9.44268 169.61 10.0453 169.792 10.856L169.168 10.6C169.424 9.94935 169.872 9.42668 170.512 9.03201C171.152 8.63735 171.898 8.44001 172.752 8.44001ZM191.603 5.80001H193.203V17H191.603V5.80001ZM185.171 17H183.571V5.80001H185.171V17ZM191.747 12.008H185.011V10.616H191.747V12.008ZM196.331 17V8.52001H197.867V17H196.331ZM197.099 6.88801C196.8 6.88801 196.55 6.79201 196.347 6.60001C196.155 6.40801 196.059 6.17335 196.059 5.89601C196.059 5.60801 196.155 5.36801 196.347 5.17601C196.55 4.98401 196.8 4.88801 197.099 4.88801C197.398 4.88801 197.643 4.98401 197.835 5.17601C198.038 5.35735 198.139 5.58668 198.139 5.86401C198.139 6.15201 198.043 6.39735 197.851 6.60001C197.659 6.79201 197.408 6.88801 197.099 6.88801ZM200.8 17V5.12801H202.336V17H200.8ZM205.269 17V5.12801H206.805V17H205.269ZM212.169 17.096C211.465 17.096 210.793 17 210.153 16.808C209.524 16.616 209.028 16.3813 208.665 16.104L209.305 14.888C209.668 15.1333 210.116 15.3413 210.649 15.512C211.183 15.6827 211.727 15.768 212.281 15.768C212.996 15.768 213.508 15.6667 213.817 15.464C214.137 15.2613 214.297 14.9787 214.297 14.616C214.297 14.3493 214.201 14.1413 214.009 13.992C213.817 13.8427 213.561 13.7307 213.241 13.656C212.932 13.5813 212.585 13.5173 212.201 13.464C211.817 13.4 211.433 13.3253 211.049 13.24C210.665 13.144 210.313 13.016 209.993 12.856C209.673 12.6853 209.417 12.456 209.225 12.168C209.033 11.8693 208.937 11.4747 208.937 10.984C208.937 10.472 209.081 10.024 209.369 9.64001C209.657 9.25601 210.063 8.96268 210.585 8.76001C211.119 8.54668 211.748 8.44001 212.473 8.44001C213.028 8.44001 213.588 8.50935 214.153 8.64801C214.729 8.77601 215.199 8.96268 215.561 9.20801L214.905 10.424C214.521 10.168 214.121 9.99201 213.705 9.89601C213.289 9.80001 212.873 9.75201 212.457 9.75201C211.785 9.75201 211.284 9.86401 210.953 10.088C210.623 10.3013 210.457 10.5787 210.457 10.92C210.457 11.208 210.553 11.432 210.745 11.592C210.948 11.7413 211.204 11.8587 211.513 11.944C211.833 12.0293 212.185 12.104 212.569 12.168C212.953 12.2213 213.337 12.296 213.721 12.392C214.105 12.4773 214.452 12.6 214.761 12.76C215.081 12.92 215.337 13.144 215.529 13.432C215.732 13.72 215.833 14.104 215.833 14.584C215.833 15.096 215.684 15.5387 215.385 15.912C215.087 16.2853 214.665 16.5787 214.121 16.792C213.577 16.9947 212.927 17.096 212.169 17.096ZM217.145 19.368L217.945 16.136L218.153 17.064C217.844 17.064 217.582 16.968 217.369 16.776C217.166 16.584 217.065 16.3227 217.065 15.992C217.065 15.672 217.166 15.4107 217.369 15.208C217.582 15.0053 217.838 14.904 218.137 14.904C218.446 14.904 218.697 15.0107 218.889 15.224C219.081 15.4267 219.177 15.6827 219.177 15.992C219.177 16.0987 219.166 16.2053 219.145 16.312C219.134 16.408 219.108 16.5253 219.065 16.664C219.033 16.792 218.98 16.952 218.905 17.144L218.153 19.368H217.145ZM224.203 17L229.275 5.80001H230.859L235.947 17H234.267L229.739 6.69601H230.379L225.851 17H224.203ZM226.363 14.2L226.795 12.92H233.099L233.563 14.2H226.363ZM237.394 17V5.12801H238.93V17H237.394ZM246.383 17V5.80001H250.751C251.732 5.80001 252.57 5.95468 253.263 6.26401C253.956 6.57335 254.49 7.02135 254.863 7.60801C255.236 8.19468 255.423 8.89335 255.423 9.70401C255.423 10.5147 255.236 11.2133 254.863 11.8C254.49 12.376 253.956 12.8187 253.263 13.128C252.57 13.4373 251.732 13.592 250.751 13.592H247.263L247.983 12.856V17H246.383ZM253.871 17L251.023 12.936H252.735L255.615 17H253.871ZM247.983 13.016L247.263 12.232H250.703C251.727 12.232 252.5 12.0133 253.023 11.576C253.556 11.128 253.823 10.504 253.823 9.70401C253.823 8.90401 253.556 8.28535 253.023 7.84801C252.5 7.41068 251.727 7.19201 250.703 7.19201H247.263L247.983 6.39201V13.016ZM261.56 17.096C260.653 17.096 259.853 16.9093 259.16 16.536C258.477 16.1627 257.944 15.6507 257.56 15C257.187 14.3493 257 13.6027 257 12.76C257 11.9173 257.181 11.1707 257.544 10.52C257.917 9.86935 258.424 9.36268 259.064 9.00001C259.715 8.62668 260.445 8.44001 261.256 8.44001C262.077 8.44001 262.803 8.62135 263.432 8.98401C264.061 9.34668 264.552 9.85868 264.904 10.52C265.267 11.1707 265.448 11.9333 265.448 12.808C265.448 12.872 265.443 12.9467 265.432 13.032C265.432 13.1173 265.427 13.1973 265.416 13.272H258.2V12.168H264.616L263.992 12.552C264.003 12.008 263.891 11.5227 263.656 11.096C263.421 10.6693 263.096 10.3387 262.68 10.104C262.275 9.85868 261.8 9.73601 261.256 9.73601C260.723 9.73601 260.248 9.85868 259.832 10.104C259.416 10.3387 259.091 10.6747 258.856 11.112C258.621 11.5387 258.504 12.0293 258.504 12.584V12.84C258.504 13.4053 258.632 13.912 258.888 14.36C259.155 14.7973 259.523 15.1387 259.992 15.384C260.461 15.6293 261 15.752 261.608 15.752C262.109 15.752 262.563 15.6667 262.968 15.496C263.384 15.3253 263.747 15.0693 264.056 14.728L264.904 15.72C264.52 16.168 264.04 16.5093 263.464 16.744C262.899 16.9787 262.264 17.096 261.56 17.096ZM271.357 17.096C270.45 17.096 269.65 16.9093 268.957 16.536C268.274 16.1627 267.741 15.6507 267.357 15C266.984 14.3493 266.797 13.6027 266.797 12.76C266.797 11.9173 266.978 11.1707 267.341 10.52C267.714 9.86935 268.221 9.36268 268.861 9.00001C269.512 8.62668 270.242 8.44001 271.053 8.44001C271.874 8.44001 272.6 8.62135 273.229 8.98401C273.858 9.34668 274.349 9.85868 274.701 10.52C275.064 11.1707 275.245 11.9333 275.245 12.808C275.245 12.872 275.24 12.9467 275.229 13.032C275.229 13.1173 275.224 13.1973 275.213 13.272H267.997V12.168H274.413L273.789 12.552C273.8 12.008 273.688 11.5227 273.453 11.096C273.218 10.6693 272.893 10.3387 272.477 10.104C272.072 9.85868 271.597 9.73601 271.053 9.73601C270.52 9.73601 270.045 9.85868 269.629 10.104C269.213 10.3387 268.888 10.6747 268.653 11.112C268.418 11.5387 268.301 12.0293 268.301 12.584V12.84C268.301 13.4053 268.429 13.912 268.685 14.36C268.952 14.7973 269.32 15.1387 269.789 15.384C270.258 15.6293 270.797 15.752 271.405 15.752C271.906 15.752 272.36 15.6667 272.765 15.496C273.181 15.3253 273.544 15.0693 273.853 14.728L274.701 15.72C274.317 16.168 273.837 16.5093 273.261 16.744C272.696 16.9787 272.061 17.096 271.357 17.096ZM287.986 8.44001C288.669 8.44001 289.271 8.57335 289.794 8.84001C290.317 9.10668 290.722 9.51201 291.01 10.056C291.309 10.6 291.458 11.288 291.458 12.12V17H289.922V12.296C289.922 11.4747 289.73 10.856 289.346 10.44C288.962 10.024 288.423 9.81601 287.73 9.81601C287.218 9.81601 286.77 9.92268 286.386 10.136C286.002 10.3493 285.703 10.664 285.49 11.08C285.287 11.496 285.186 12.0133 285.186 12.632V17H283.65V12.296C283.65 11.4747 283.458 10.856 283.074 10.44C282.701 10.024 282.162 9.81601 281.458 9.81601C280.957 9.81601 280.514 9.92268 280.13 10.136C279.746 10.3493 279.447 10.664 279.234 11.08C279.021 11.496 278.914 12.0133 278.914 12.632V17H277.378V8.52001H278.85V10.776L278.61 10.2C278.877 9.64535 279.287 9.21335 279.842 8.90401C280.397 8.59468 281.042 8.44001 281.778 8.44001C282.589 8.44001 283.287 8.64268 283.874 9.04801C284.461 9.44268 284.845 10.0453 285.026 10.856L284.402 10.6C284.658 9.94935 285.106 9.42668 285.746 9.03201C286.386 8.63735 287.133 8.44001 287.986 8.44001ZM34.68 39V27.8H36.28V39H34.68ZM41.8411 39.096C41.1371 39.096 40.4651 39 39.8251 38.808C39.1958 38.616 38.6998 38.3813 38.3371 38.104L38.9771 36.888C39.3398 37.1333 39.7878 37.3413 40.3211 37.512C40.8545 37.6827 41.3985 37.768 41.9531 37.768C42.6678 37.768 43.1798 37.6667 43.4891 37.464C43.8091 37.2613 43.9691 36.9787 43.9691 36.616C43.9691 36.3493 43.8731 36.1413 43.6811 35.992C43.4891 35.8427 43.2331 35.7307 42.9131 35.656C42.6038 35.5813 42.2571 35.5173 41.8731 35.464C41.4891 35.4 41.1051 35.3253 40.7211 35.24C40.3371 35.144 39.9851 35.016 39.6651 34.856C39.3451 34.6853 39.0891 34.456 38.8971 34.168C38.7051 33.8693 38.6091 33.4747 38.6091 32.984C38.6091 32.472 38.7531 32.024 39.0411 31.64C39.3291 31.256 39.7345 30.9627 40.2571 30.76C40.7905 30.5467 41.4198 30.44 42.1451 30.44C42.6998 30.44 43.2598 30.5093 43.8251 30.648C44.4011 30.776 44.8705 30.9627 45.2331 31.208L44.5771 32.424C44.1931 32.168 43.7931 31.992 43.3771 31.896C42.9611 31.8 42.5451 31.752 42.1291 31.752C41.4571 31.752 40.9558 31.864 40.6251 32.088C40.2945 32.3013 40.1291 32.5787 40.1291 32.92C40.1291 33.208 40.2251 33.432 40.4171 33.592C40.6198 33.7413 40.8758 33.8587 41.1851 33.944C41.5051 34.0293 41.8571 34.104 42.2411 34.168C42.6251 34.2213 43.0091 34.296 43.3931 34.392C43.7771 34.4773 44.1238 34.6 44.4331 34.76C44.7531 34.92 45.0091 35.144 45.2011 35.432C45.4038 35.72 45.5051 36.104 45.5051 36.584C45.5051 37.096 45.3558 37.5387 45.0571 37.912C44.7585 38.2853 44.3371 38.5787 43.7931 38.792C43.2491 38.9947 42.5985 39.096 41.8411 39.096ZM47.4248 39V27.128H48.9608V39H47.4248ZM57.1575 39V37.208L57.0775 36.872V33.816C57.0775 33.1653 56.8855 32.664 56.5015 32.312C56.1282 31.9493 55.5628 31.768 54.8055 31.768C54.3042 31.768 53.8135 31.8533 53.3335 32.024C52.8535 32.184 52.4482 32.4027 52.1175 32.68L51.4775 31.528C51.9148 31.176 52.4375 30.9093 53.0455 30.728C53.6642 30.536 54.3095 30.44 54.9815 30.44C56.1442 30.44 57.0402 30.7227 57.6695 31.288C58.2988 31.8533 58.6135 32.7173 58.6135 33.88V39H57.1575ZM54.3735 39.096C53.7442 39.096 53.1895 38.9893 52.7095 38.776C52.2402 38.5627 51.8775 38.2693 51.6215 37.896C51.3655 37.512 51.2375 37.08 51.2375 36.6C51.2375 36.1413 51.3442 35.7253 51.5575 35.352C51.7815 34.9787 52.1388 34.68 52.6295 34.456C53.1308 34.232 53.8028 34.12 54.6455 34.12H57.3335V35.224H54.7095C53.9415 35.224 53.4242 35.352 53.1575 35.608C52.8908 35.864 52.7575 36.1733 52.7575 36.536C52.7575 36.952 52.9228 37.288 53.2535 37.544C53.5842 37.7893 54.0428 37.912 54.6295 37.912C55.2055 37.912 55.7068 37.784 56.1335 37.528C56.5708 37.272 56.8855 36.8987 57.0775 36.408L57.3815 37.464C57.1788 37.9653 56.8215 38.3653 56.3095 38.664C55.7975 38.952 55.1522 39.096 54.3735 39.096ZM65.984 30.44C66.6773 30.44 67.2853 30.5733 67.808 30.84C68.3413 31.1067 68.7573 31.512 69.056 32.056C69.3547 32.6 69.504 33.288 69.504 34.12V39H67.968V34.296C67.968 33.4747 67.7653 32.856 67.36 32.44C66.9653 32.024 66.4053 31.816 65.68 31.816C65.136 31.816 64.6613 31.9227 64.256 32.136C63.8507 32.3493 63.536 32.664 63.312 33.08C63.0987 33.496 62.992 34.0133 62.992 34.632V39H61.456V30.52H62.928V32.808L62.688 32.2C62.9653 31.6453 63.392 31.2133 63.968 30.904C64.544 30.5947 65.216 30.44 65.984 30.44ZM75.8506 39.096C75.0293 39.096 74.2933 38.9147 73.6426 38.552C73.0026 38.1893 72.496 37.6827 72.1226 37.032C71.7493 36.3813 71.5626 35.624 71.5626 34.76C71.5626 33.896 71.7493 33.144 72.1226 32.504C72.496 31.8533 73.0026 31.3467 73.6426 30.984C74.2933 30.6213 75.0293 30.44 75.8506 30.44C76.5653 30.44 77.2106 30.6 77.7866 30.92C78.3626 31.24 78.8213 31.72 79.1626 32.36C79.5146 33 79.6906 33.8 79.6906 34.76C79.6906 35.72 79.52 36.52 79.1786 37.16C78.848 37.8 78.3946 38.2853 77.8186 38.616C77.2426 38.936 76.5866 39.096 75.8506 39.096ZM75.9786 37.752C76.512 37.752 76.992 37.6293 77.4186 37.384C77.856 37.1387 78.1973 36.792 78.4426 36.344C78.6986 35.8853 78.8266 35.3573 78.8266 34.76C78.8266 34.152 78.6986 33.6293 78.4426 33.192C78.1973 32.744 77.856 32.3973 77.4186 32.152C76.992 31.9067 76.512 31.784 75.9786 31.784C75.4346 31.784 74.9493 31.9067 74.5226 32.152C74.096 32.3973 73.7546 32.744 73.4986 33.192C73.2426 33.6293 73.1146 34.152 73.1146 34.76C73.1146 35.3573 73.2426 35.8853 73.4986 36.344C73.7546 36.792 74.096 37.1387 74.5226 37.384C74.9493 37.6293 75.4346 37.752 75.9786 37.752ZM78.8746 39V36.712L78.9706 34.744L78.8106 32.776V27.128H80.3466V39H78.8746ZM82.6449 41.368L83.4449 38.136L83.6529 39.064C83.3435 39.064 83.0822 38.968 82.8689 38.776C82.6662 38.584 82.5649 38.3227 82.5649 37.992C82.5649 37.672 82.6662 37.4107 82.8689 37.208C83.0822 37.0053 83.3382 36.904 83.6369 36.904C83.9462 36.904 84.1969 37.0107 84.3889 37.224C84.5809 37.4267 84.6769 37.6827 84.6769 37.992C84.6769 38.0987 84.6662 38.2053 84.6449 38.312C84.6342 38.408 84.6075 38.5253 84.5649 38.664C84.5329 38.792 84.4795 38.952 84.4049 39.144L83.6529 41.368H82.6449ZM93.9996 39L99.0716 27.8H100.656L105.744 39H104.064L99.5356 28.696H100.176L95.6476 39H93.9996ZM96.1596 36.2L96.5916 34.92H102.896L103.36 36.2H96.1596ZM111.686 39.096C110.961 39.096 110.305 38.936 109.718 38.616C109.142 38.2853 108.684 37.8 108.342 37.16C108.012 36.52 107.846 35.72 107.846 34.76C107.846 33.8 108.017 33 108.358 32.36C108.71 31.72 109.174 31.24 109.75 30.92C110.337 30.6 110.982 30.44 111.686 30.44C112.518 30.44 113.254 30.6213 113.894 30.984C114.534 31.3467 115.041 31.8533 115.414 32.504C115.788 33.144 115.974 33.896 115.974 34.76C115.974 35.624 115.788 36.3813 115.414 37.032C115.041 37.6827 114.534 38.1893 113.894 38.552C113.254 38.9147 112.518 39.096 111.686 39.096ZM107.19 39V27.128H108.726V32.776L108.566 34.744L108.662 36.712V39H107.19ZM111.558 37.752C112.102 37.752 112.588 37.6293 113.014 37.384C113.452 37.1387 113.793 36.792 114.038 36.344C114.294 35.8853 114.422 35.3573 114.422 34.76C114.422 34.152 114.294 33.6293 114.038 33.192C113.793 32.744 113.452 32.3973 113.014 32.152C112.588 31.9067 112.102 31.784 111.558 31.784C111.025 31.784 110.54 31.9067 110.102 32.152C109.676 32.3973 109.334 32.744 109.078 33.192C108.833 33.6293 108.71 34.152 108.71 34.76C108.71 35.3573 108.833 35.8853 109.078 36.344C109.334 36.792 109.676 37.1387 110.102 37.384C110.54 37.6293 111.025 37.752 111.558 37.752ZM121.665 39.096C120.939 39.096 120.299 38.9627 119.745 38.696C119.201 38.4293 118.774 38.024 118.465 37.48C118.166 36.9253 118.017 36.232 118.017 35.4V30.52H119.553V35.224C119.553 36.056 119.75 36.68 120.145 37.096C120.55 37.512 121.115 37.72 121.841 37.72C122.374 37.72 122.838 37.6133 123.233 37.4C123.627 37.176 123.931 36.856 124.145 36.44C124.358 36.0133 124.465 35.5013 124.465 34.904V30.52H126.001V39H124.545V36.712L124.785 37.32C124.507 37.8853 124.091 38.3227 123.537 38.632C122.982 38.9413 122.358 39.096 121.665 39.096ZM133.446 39V27.8H138.166C139.36 27.8 140.411 28.0347 141.318 28.504C142.235 28.9733 142.944 29.6293 143.446 30.472C143.958 31.3147 144.214 32.2907 144.214 33.4C144.214 34.5093 143.958 35.4853 143.446 36.328C142.944 37.1707 142.235 37.8267 141.318 38.296C140.411 38.7653 139.36 39 138.166 39H133.446ZM135.046 37.608H138.07C138.998 37.608 139.798 37.432 140.47 37.08C141.152 36.728 141.68 36.2373 142.054 35.608C142.427 34.968 142.614 34.232 142.614 33.4C142.614 32.5573 142.427 31.8213 142.054 31.192C141.68 30.5627 141.152 30.072 140.47 29.72C139.798 29.368 138.998 29.192 138.07 29.192H135.046V37.608ZM150.968 30.44C151.662 30.44 152.27 30.5733 152.792 30.84C153.326 31.1067 153.742 31.512 154.04 32.056C154.339 32.6 154.488 33.288 154.488 34.12V39H152.952V34.296C152.952 33.4747 152.75 32.856 152.344 32.44C151.95 32.024 151.39 31.816 150.664 31.816C150.12 31.816 149.646 31.9227 149.24 32.136C148.835 32.3493 148.52 32.664 148.296 33.08C148.083 33.496 147.976 34.0133 147.976 34.632V39H146.44V27.128H147.976V32.808L147.672 32.2C147.95 31.6453 148.376 31.2133 148.952 30.904C149.528 30.5947 150.2 30.44 150.968 30.44ZM162.595 39V37.208L162.515 36.872V33.816C162.515 33.1653 162.323 32.664 161.939 32.312C161.566 31.9493 161 31.768 160.243 31.768C159.742 31.768 159.251 31.8533 158.771 32.024C158.291 32.184 157.886 32.4027 157.555 32.68L156.915 31.528C157.352 31.176 157.875 30.9093 158.483 30.728C159.102 30.536 159.747 30.44 160.419 30.44C161.582 30.44 162.478 30.7227 163.107 31.288C163.736 31.8533 164.051 32.7173 164.051 33.88V39H162.595ZM159.811 39.096C159.182 39.096 158.627 38.9893 158.147 38.776C157.678 38.5627 157.315 38.2693 157.059 37.896C156.803 37.512 156.675 37.08 156.675 36.6C156.675 36.1413 156.782 35.7253 156.995 35.352C157.219 34.9787 157.576 34.68 158.067 34.456C158.568 34.232 159.24 34.12 160.083 34.12H162.771V35.224H160.147C159.379 35.224 158.862 35.352 158.595 35.608C158.328 35.864 158.195 36.1733 158.195 36.536C158.195 36.952 158.36 37.288 158.691 37.544C159.022 37.7893 159.48 37.912 160.067 37.912C160.643 37.912 161.144 37.784 161.571 37.528C162.008 37.272 162.323 36.8987 162.515 36.408L162.819 37.464C162.616 37.9653 162.259 38.3653 161.747 38.664C161.235 38.952 160.59 39.096 159.811 39.096ZM171.39 39.096C170.664 39.096 170.008 38.936 169.422 38.616C168.846 38.2853 168.387 37.8 168.046 37.16C167.715 36.52 167.55 35.72 167.55 34.76C167.55 33.8 167.72 33 168.062 32.36C168.414 31.72 168.878 31.24 169.454 30.92C170.04 30.6 170.686 30.44 171.39 30.44C172.222 30.44 172.958 30.6213 173.598 30.984C174.238 31.3467 174.744 31.8533 175.118 32.504C175.491 33.144 175.678 33.896 175.678 34.76C175.678 35.624 175.491 36.3813 175.118 37.032C174.744 37.6827 174.238 38.1893 173.598 38.552C172.958 38.9147 172.222 39.096 171.39 39.096ZM166.894 39V27.128H168.43V32.776L168.27 34.744L168.366 36.712V39H166.894ZM171.262 37.752C171.806 37.752 172.291 37.6293 172.718 37.384C173.155 37.1387 173.496 36.792 173.742 36.344C173.998 35.8853 174.126 35.3573 174.126 34.76C174.126 34.152 173.998 33.6293 173.742 33.192C173.496 32.744 173.155 32.3973 172.718 32.152C172.291 31.9067 171.806 31.784 171.262 31.784C170.728 31.784 170.243 31.9067 169.806 32.152C169.379 32.3973 169.038 32.744 168.782 33.192C168.536 33.6293 168.414 34.152 168.414 34.76C168.414 35.3573 168.536 35.8853 168.782 36.344C169.038 36.792 169.379 37.1387 169.806 37.384C170.243 37.6293 170.728 37.752 171.262 37.752ZM177.8 39V30.52H179.336V39H177.8ZM178.568 28.888C178.269 28.888 178.018 28.792 177.816 28.6C177.624 28.408 177.528 28.1733 177.528 27.896C177.528 27.608 177.624 27.368 177.816 27.176C178.018 26.984 178.269 26.888 178.568 26.888C178.866 26.888 179.112 26.984 179.304 27.176C179.506 27.3573 179.608 27.5867 179.608 27.864C179.608 28.152 179.512 28.3973 179.32 28.6C179.128 28.792 178.877 28.888 178.568 28.888ZM181.661 41.368L182.461 38.136L182.669 39.064C182.359 39.064 182.098 38.968 181.885 38.776C181.682 38.584 181.581 38.3227 181.581 37.992C181.581 37.672 181.682 37.4107 181.885 37.208C182.098 37.0053 182.354 36.904 182.653 36.904C182.962 36.904 183.213 37.0107 183.405 37.224C183.597 37.4267 183.693 37.6827 183.693 37.992C183.693 38.0987 183.682 38.2053 183.661 38.312C183.65 38.408 183.623 38.5253 183.581 38.664C183.549 38.792 183.495 38.952 183.421 39.144L182.669 41.368H181.661ZM195.054 39.128C193.582 39.128 192.425 38.7067 191.582 37.864C190.74 37.0213 190.318 35.7893 190.318 34.168V27.8H191.918V34.104C191.918 35.352 192.19 36.264 192.734 36.84C193.289 37.416 194.068 37.704 195.07 37.704C196.084 37.704 196.862 37.416 197.406 36.84C197.961 36.264 198.238 35.352 198.238 34.104V27.8H199.79V34.168C199.79 35.7893 199.369 37.0213 198.526 37.864C197.694 38.7067 196.537 39.128 195.054 39.128ZM201.14 39L206.212 27.8H207.796L212.884 39H211.204L206.676 28.696H207.316L202.788 39H201.14ZM203.3 36.2L203.732 34.92H210.036L210.5 36.2H203.3ZM216.011 32.632H221.771V33.992H216.011V32.632ZM216.155 37.608H222.683V39H214.555V27.8H222.459V29.192H216.155V37.608Z" fill="black"/>
<path d="M17.5 11.75C17.5 17.4375 10.5 22.25 10.5 22.25C10.5 22.25 3.5 17.4375 3.5 11.75C3.5 9.8935 4.2375 8.11302 5.55025 6.80027C6.86301 5.48751 8.64349 4.75001 10.5 4.75001C12.3565 4.75001 14.137 5.48751 15.4497 6.80027C16.7625 8.11302 17.5 9.8935 17.5 11.75Z" stroke="#0B0736" stroke-width="1.5"/>
<path d="M13.125 11.75C13.125 12.4462 12.8484 13.1139 12.3562 13.6062C11.8639 14.0985 11.1962 14.375 10.5 14.375C9.80381 14.375 9.13613 14.0985 8.64385 13.6062C8.15156 13.1139 7.875 12.4462 7.875 11.75C7.875 11.0538 8.15156 10.3861 8.64385 9.89386C9.13613 9.40158 9.80381 9.12501 10.5 9.12501C11.1962 9.12501 11.8639 9.40158 12.3562 9.89386C12.8484 10.3861 13.125 11.0538 13.125 11.75Z" stroke="#0B0736" stroke-width="1.5"/>
</svg>`;
  return `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svgString)}`;
};

const windowWidth = ref(window.innerWidth);

    onMounted(() => {
      if (props.offerOnly) {
        fetchProperty();
        return;
      }
  //         console.log('Current User:', getCurrentUser());
  // console.log('Roles:', getCurrentUser()?.roles);
  // console.log('is_listing_team:', getCurrentUser()?.is_listing_team);
  // console.log('canApproveListings:', canApproveListings.value);
        window.addEventListener('resize', () => {
          windowWidth.value = window.innerWidth;
          schedulePropertySidebarSync();
        });
      fetchProperty();
      fetchComments();
      fetchCommentsStats();
      document.addEventListener('keydown', handleKeydown);
      // fetchInternalUpdates();
      document.addEventListener('click', (e) => {
        if (!e.target.closest('.property-actions-accordion')) {
          closeActionsDropdown();
        }
      });
      
      setTimeout(() => {
        listenForAccessRequestUpdates();
      }, 1000);

      bindPropertySidebarScroll();
      nextTick(() => {
        schedulePropertySidebarSync();
        setTimeout(schedulePropertySidebarSync, 100);
        setTimeout(schedulePropertySidebarSync, 500);
      });
    });

    onUnmounted(() => {
      unbindPropertySidebarScroll();
      if (propertySidebarSyncRaf) {
        cancelAnimationFrame(propertySidebarSyncRaf);
      }
      document.body.classList.remove('ps-mobile-agent-bar-open');
      document.body.classList.remove('mobile-listing-sheet-open');
    });

    watch(loading, (isLoading) => {
      if (!isLoading) {
        nextTick(() => {
          schedulePropertySidebarSync();
          setTimeout(schedulePropertySidebarSync, 150);
        });
      }
    });

    // Cleanup listeners
    const cleanup = () => {
      document.removeEventListener('keydown', handleKeydown);
      cleanupEchoListeners();
    };
    
    // Payment Plan Functions
const parsePaymentPlans = (property) => {
  const paymentPlan = property.payment_plan_json || property.payment_plan;
  
  if (!paymentPlan) return [];
  
  try {
    if (typeof paymentPlan === 'string' && paymentPlan.trim().startsWith('[')) {
      const parsed = JSON.parse(paymentPlan);
      return Array.isArray(parsed) ? parsed : [parsed];
    }
    
    if (typeof paymentPlan === 'string') {
      return [paymentPlan];
    }
    
    if (Array.isArray(paymentPlan)) {
      return paymentPlan;
    }
    
    return [];
  } catch (e) {
    console.error('Error parsing payment plans:', e);
    return [paymentPlan];
  }
};

const hasPaymentPlans = (property) => {
  const plans = parsePaymentPlans(property);
  return plans.length > 0;
};

const isArrayPaymentPlan = (paymentPlan) => {
  if (!paymentPlan) return false;
  
  try {
    if (typeof paymentPlan === 'string' && paymentPlan.trim().startsWith('[')) {
      const parsed = JSON.parse(paymentPlan);
      return Array.isArray(parsed);
    }
    return Array.isArray(paymentPlan);
  } catch (e) {
    return false;
  }
};

const formatPaymentPlan = (paymentPlan) => {
  if (!paymentPlan) return '';
  
  const plans = parsePaymentPlans({ payment_plan: paymentPlan });
  return plans.join(', ');
};

const mobileHeroChips = computed(() => {
  const p = property.value;
  if (!p) return [];
  const chips = [];
  if (p.handover_date) {
    chips.push({ label: 'Handover', value: formatDate(p.handover_date) });
  }
  const plan = formatPaymentPlan(p.payment_plan_json || p.payment_plan);
  if (plan && plan !== 'N/A' && plan !== 'Not specified') {
    chips.push({ label: 'Payment Plan', value: plan });
  }
  return chips;
});

// Add to computed properties
const getPaymentPlans = computed(() => {
  if (!property.value) return [];
  return parsePaymentPlans(property.value);
});
const handleCancelViewingClick = (event) => {
  if (event) {
    event.preventDefault();
    event.stopPropagation();
    event.stopImmediatePropagation();
  }
  
  closeActionsDropdown();
  
  Swal.fire({
    title: 'Cancel Viewing Request?',
    html: `
      <div class="text-start">
        <p><strong>Viewing Details:</strong></p>
        <p>Date: ${requestStatus.value?.viewing_details?.date ? formatDate(requestStatus.value.viewing_details.date) : 'N/A'}</p>
        <p>Time: ${requestStatus.value?.viewing_details?.time ? formatTime(requestStatus.value.viewing_details.time) : 'N/A'}</p>
        <div class="mb-3">
          <label class="form-label"><strong>Cancellation Reason *</strong></label>
          <textarea 
            id="cancelReasonInput" 
            class="form-control" 
            rows="4" 
            placeholder="Please provide a reason for cancelling this viewing request..."
            style="font-size: 14px;"
            maxlength="255"
            required
          ></textarea>
          <div class="text-end mt-1">
            <small class="text-muted" id="charCount">0/255</small>
          </div>
          <small class="text-danger mt-1" id="errorMsg" style="display: none;">Reason is required</small>
        </div>
      </div>
    `,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#dc3545',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, Cancel Request',
    cancelButtonText: 'Keep Request',
    reverseButtons: true,
    allowOutsideClick: false,
    preConfirm: () => {
      const reasonInput = document.getElementById('cancelReasonInput');
      const errorMsg = document.getElementById('errorMsg');
      
      if (!reasonInput.value.trim()) {
        errorMsg.style.display = 'block';
        reasonInput.focus();
        return false;
      }
      
      return { reason: reasonInput.value.trim() };
    },
    didOpen: () => {
      const textarea = document.getElementById('cancelReasonInput');
      const charCount = document.getElementById('charCount');
      const errorMsg = document.getElementById('errorMsg');
      
      textarea.addEventListener('input', () => {
        charCount.textContent = `${textarea.value.length}/255`;
        if (textarea.value.trim()) {
          errorMsg.style.display = 'none';
        }
      });
      
      setTimeout(() => {
        textarea.focus();
      }, 100);
    }
  }).then(async (result) => {
    if (result.isConfirmed && result.value) {
      try {
        cancellingSpecificRequest.value = true;
        
        const response = await api.post(`/listings/access-requests/${property.value.id}/cancel`, {
          request_type: 'viewing',
          cancellation_reason: result.value.reason
        });
        
        if (response.data.status) {
          proxy.$showNotification('Viewing request cancelled successfully!', 'success');
          requestStatus.value.viewing_status = null;
          requestStatus.value.viewing_details = null;
          await fetchRequestStatus();
        }
      } catch (err) {
        handleApiError(err, 'Failed to cancel viewing request');
      } finally {
        cancellingSpecificRequest.value = false;
      }
    }
  });
};
const openDriveLink = () => {
  if (!property?.value.drive_link) return;

  // Open the link in a new window
  window.open(property.value.drive_link, '_blank', 'noopener,noreferrer');
}

const propertyMenuHandlers = {
  'approve-listing': () => runPropertyMenuAction(approveListing),
  'reject-listing': () => runPropertyMenuAction(openRejectFromDetailsModal),
  'create-offer': () => runPropertyMenuAction(generatePDF),
  'view-offers': () => runPropertyMenuAction(showOfferHistory),
  'delete-property': () => runPropertyMenuAction(confirmDeleteProperty),
  'edit-property': () => runPropertyMenuAction(editProperty),
  'toggle-active': () => runPropertyMenuAction(toggleActive),
  'assign-agent': () => runPropertyMenuAction(openAssignAgentModal),
  'chat-agent': () => runPropertyMenuAction(openChatWithAgent),
  'mark-sold': () => runPropertyMenuAction(openSoldOutModal),
  'revert-sold': () => runPropertyMenuAction(revertFromConverted),
  'mark-rented': () => runPropertyMenuAction(openRentedModal),
  'revert-rented': () => runPropertyMenuAction(revertFromRented),
  'cancel-viewing': (event) => runPropertyMenuAction(() => handleCancelViewingClick(event)),
  'request-viewing': () => runPropertyMenuAction(openViewingModal),
  'cancel-request': (type) => runPropertyMenuAction(() => cancelRequest(type)),
  'request-unit-number': () => runPropertyMenuAction(requestUnitNumber),
  'request-owner-info': () => runPropertyMenuAction(requestOwnerInfo),
      'view-history': () => runPropertyMenuAction(openHistoryModal),
};


// ========== Internal Updates ==========
const internalUpdates = ref([]);
const newUpdateText = ref('');
const submittingUpdate = ref(false);
const loadingUpdates = ref(false);

// ========== Approved Viewings ==========
const approvedViewings = ref([]);
const loadingApprovedViewings = ref(false);

const canViewPropertyViewings = computed(() => {
  const user = getCurrentUser();
  if (!user) return false;

  return property.value?.user_permissions?.is_owner ||
         user.roles?.includes('super_admin') ||
         
         (user.roles?.includes('manager') && user.is_listing_team) ||
         user.id === 30;
});

const sidebarHasExtraWidgets = computed(() => {
  if (onlyShow.value || isMobileViewport.value) return false;
  return canViewInternalUpdates.value || canViewPropertyViewings.value;
});

const fetchApprovedViewings = async () => {
  if (!property.value?.id) return;
  if (!canViewPropertyViewings.value) return;

  try {
    loadingApprovedViewings.value = true;
    const response = await api.get(
      `/listings/properties/${property.value.id}/approved-viewings`
    );

    if (response.data.status) {
      approvedViewings.value = response.data.data || [];
    }
  } catch (error) {
    console.error('Error fetching approved viewings:', error);
  } finally {
    loadingApprovedViewings.value = false;
    schedulePropertySidebarSync();
  }
};

// هل المستخدم يمكنه رؤية التحديثات الداخلية؟
const canViewInternalUpdates = computed(() => {
  const user = getCurrentUser();
  if (!user) return false;
  
  return property.value?.user_permissions?.is_owner ||
         user.roles?.includes('super_admin') ||
        
         (user.roles?.includes('manager') && user.is_listing_team) ||
         user.id === 30;
});

// هل المستخدم يمكنه إضافة تحديث؟
const canAddInternalUpdate = computed(() => {
  const user = getCurrentUser();
  if (!user) return false;
  
  return property.value?.agent?.id === user.id ||
         user.roles?.includes('super_admin');
});

// جلب التحديثات
const fetchInternalUpdates = async () => {
   if (!property.value || !property.value.id) {
    console.log('⏳ Property not loaded yet, skipping internal updates fetch');
    return;
  }
  if (!canViewInternalUpdates.value) return;
  
  try {
    loadingUpdates.value = true;
    const response = await api.get(
      `/listings/properties/${property.value.id}/internal-updates`
    );
    
    if (response.data.status) {
      // internalUpdates.value = response.data.data;
       internalUpdates.value = response.data.data.map(update => ({
        ...update,
        created_at_human: formatDateTime(update.created_at)
      }));
    }
  } catch (error) {
    console.error('Error fetching updates:', error);
    proxy.$showNotification('Failed to load internal updates', 'error');
  } finally {
    loadingUpdates.value = false;
    schedulePropertySidebarSync();
  }
};

// إضافة تحديث جديد
const submitInternalUpdate = async () => {
  if (!newUpdateText.value.trim() || submittingUpdate.value) return;
  
  try {
    submittingUpdate.value = true;
    
    const response = await api.post(
      `/listings/properties/${property.value.id}/internal-updates`,
      { content: newUpdateText.value.trim() }
    );
    
    if (response.data.status) {
      const created = response.data.data;
      internalUpdates.value.unshift({
        ...created,
        created_at_human: formatDateTime(created.created_at),
      });
      newUpdateText.value = '';
      proxy.$showNotification('Update added successfully!', 'success');
    }
  } catch (error) {
    console.error('Error adding update:', error);
    proxy.$showNotification('Failed to add update', 'error');
  } finally {
    submittingUpdate.value = false;
  }
};

// حذف تحديث
const deleteInternalUpdate = async (updateId) => {
  const confirmed = await Swal.fire({
    title: 'Delete Update?',
    text: 'This action cannot be undone.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#dc3545',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, Delete'
  });
  
  if (!confirmed.isConfirmed) return;
  
  try {
    const response = await api.delete(
      `/listings/properties/${property.value.id}/internal-updates/${updateId}`
    );
    
    if (response.data.status) {
      internalUpdates.value = internalUpdates.value.filter(
        u => u.id !== updateId
      );
      proxy.$showNotification('Update deleted successfully!', 'success');
    }
  } catch (error) {
    console.error('Error deleting update:', error);
    proxy.$showNotification('Failed to delete update', 'error');
  }
};

const canDeleteUpdate = (update) => {
  const user = getCurrentUser();
  if (!user) return false;
  
  return update.user.id === user.id ||
         user.roles?.includes('super_admin') ;
};

// ========== History ==========
const showHistoryModal = ref(false);
const historyData = ref([]);
const loadingHistory = ref(false);

const canViewHistory = computed(() => {
    const user = getCurrentUser();
    if (!user) return false;
    return (user.roles?.includes('super_admin') ||
         
           (user.roles?.includes('manager') && user.is_listing_team) ) && property.value?.user_permissions?.can_assign_agent;
});

const openHistoryModal = async () => {
    showHistoryModal.value = true;
    await fetchHistory();
};

const fetchHistory = async () => {
    if (!property.value?.id) return;
    try {
        loadingHistory.value = true;
        const response = await api.get(`/listings/properties/${property.value.id}/activities`);
        if (response.data.status) {
            historyData.value = response.data.data;
        }
    } catch (error) {
        console.error('Error fetching history:', error);
        proxy.$showNotification('Failed to load history', 'error');
    } finally {
        loadingHistory.value = false;
    }
};

const getHistoryIcon = (event) => {
    const icons = {
        created: 'ri-add-circle-line',
        updated: 'ri-edit-line',
        deleted: 'ri-delete-bin-line',
        assigned: 'ri-user-shared-line',
        approved: 'ri-check-line',
        rejected: 'ri-close-circle-line',
        converted: 'ri-exchange-line',
        rented: 'ri-home-gear-line',
        'status-changed': 'ri-exchange-line',
    };
    return icons[event] || 'ri-information-line';
};

    return {
      propertySidebarColRef,
      propertySidebarStickyRef,
      propertySidebarAgentRef,
      propertySidebarUpdatesRef,
      propertySidebarSpacerRef,
      isMobileViewport,
      mobileGalleryBadges,
      mobileStatusBadges,
      mobileCommentComposeOpen,
      desktopGalleryBadges,
      mobilePurposeLabel,
      mobileListingTitle,
      desktopListingTitle,
      desktopLocationLabel,
      desktopSpecTiles,
      rentPriceMeta,
      mobileLocationLabel,
      mobileSpecs,
      mobileSpecSentence,
      mobileDetailRows,
      mobileDetailPreview,
      projectDeveloperLogo,
      pfSheet,
      pfSheetTitle,
      openPfSheet,
      closePfSheet,
      mobileHeroChips,
      property,
      logo,
      propertyIcon,
      bedIcon,
      bathIcon,
      sqftIcon,
      loading,
      error,
      currentMainImage,
      galleryMainIndex,
      chatMessage,
      showLightbox,
      currentImageIndex,
      loadingRequest,
      cancellingRequest,
      requestStatus,
      showOwnerDetailsModal,
      isPropertyOwner,
      canEditProperty,
      canToggleActive,
      canDeleteProperty,
      canEditOrDelete,
      canShowOffers,
      canGenerateOffer,
      hasMortgageInfo,
      hasPaymentDetails,
      canRequestUnitNumber,
      canRequestOwnerInfo,
      hasOwnerDocuments,
      getApprovedOwnerData,
      getOwnerDataForModal,
      ownerCardFullName,
      ownerCardInitials,
      ownerCardChips,
      ownerHasContact,
      hasPersonalInfo,
      getUnitNumber,
      mobileShowsUnitNumber,
      mobileShowsOwnerInfo,
      setMainImage,
      nextMainGalleryImage,
      prevMainGalleryImage,
      openLightbox,
      closeLightbox,
      nextImage,
      prevImage,
      setCurrentImage,
      editProperty,
      confirmDeleteProperty,
      requestUnitNumber,
      requestOwnerInfo,
      cancelRequest,
      openCancelModal,
      VIEWING_CANCEL_REASONS,
      refreshRequests,
      copyOwnerModalInfo,
      callOwner,
      emailOwner,
      whatsappOwner,
      getImageUrl,
      getFirstGalleryImage,
      getMainGalleryImage,
      getGalleryTallTiles,
      getGallerySmallTiles,
      getGalleryThumbnails,
      formatPrice,
      formatDate,
      openOwnerDetailsModal,
      handleAvatarError,
      getLocationLabel,
      viewDocument,
      // Comments system
      comments,
      commentsStats,
      loadingComments,
      submittingComment,
      newComment,
      activeReply,
      replyText,
      editingComment,
      isAuthenticated,
      fetchComments,
      fetchCommentsStats,
      getRatingPercentage,
      getRatingCount,
      submitComment,
      toggleReply,
      cancelReply,
      submitReply,
      editComment,
      updateComment,
      deleteComment,
      canEditComment,
      formatCommentDate,
      // Area Hierarchy
      areaHierarchy,
      hasAreaHierarchy,
      hasAreaChildren,
      getAreaType,
      getLevelType,
      // New method
      goToAgentDetails,
      agentProfileOpen,
      agentProfileId,
      openChatWithAgent,
      showChatPopup,
      chatAgent,
      chatListingId,
      //pdf
      generatePDF,
      buildOfferPdf,
      brandCompanyShort,
      brandCompanyFull,
      showOfferHistory,
        // Dropdown and Modal
        showActionsDropdown,
        showAssignAgentModal,
        selectedAgentId,
        assignmentNotes,
        assigningAgent,
        availableAgents,
        canAssignAgent,
        canUsePropertyChat,
        onlyShow,
        canMarkAsConverted,
        toggleActionsDropdown,
        closeActionsDropdown,
        mobilePropertyActionsOpen,
        openMobilePropertyActions,
        closeMobilePropertyActions,
        propertyMenuHandlers,
        toggleArchive,
        toggleActive,
        openAssignAgentModal,
        assignToAgent,
        markAsSold,
        revertFromConverted,
        openSoldOutModal,
        showSoldOutModal,
 soldByChoice,
        showSoldSellerStep,
        pendingSoldAgentIsMe,
        soldSellerSubmitting,
        backFromSoldSeller,
        soldSeller,
        soldSellerDocTypes,
        soldSellerFiles,
        setSoldSellerFiles,
        soldSellerRequiredDocTypes,
        soldSellerShowErrors,
        soldSellerErrors,
        continueSoldSeller,
        showLandlordStep,
        continueLandlord,
        backFromLandlord,
        showAddOwnerModal,
        newOwner,
        isSubmittingOwner,
        ownerNationalities,
        ownerLocations,
        selectSoldBy,
        closeSoldOutModal,
        openAddOwnerModal,
        submitNewOwnerAndMarkSold,
        resetNewOwnerForm,
        onlyLettersOwner,
        onlyNumbersOwner,
        handleOwnerNationalityChange,
        getOwnerLocationLabel,
        getOwnerLocationPlaceholder,
        fetchOwnerLocations,
        handleOwnerFileUpload,
        handleOwnerAdditionalDocumentsUpload,
        removeOwnerAdditionalDocument, 

          openFloorPlanSlider,
    closeFloorPlanSlider,
    nextFloorPlan,
    prevFloorPlan,
    setCurrentFloorPlan,
    handleFloorPlanError,
    showFloorPlanSlider,
    currentFloorPlanIndex,
      // Cleanup
      cleanup,
        showViewingModal,
  submittingViewing,
  viewingRequest,
  timeSlots,
  today,
  openViewingModal,
  submitViewingRequest,
  formatTime,
  canRequestViewing,
  cancelViewingRequest,
  getPaymentPlans,
  hasPaymentPlans,
  isArrayPaymentPlan ,
  formatPaymentPlan,
  parsePaymentPlans ,
  handleCancelViewingClick ,
   openDriveLink,
   hasAdditionalFeatures,
   additionalFeaturesList,
   
       selectedSoldByAgent,
    availableAgentsForSoldBy,
    loadingAgentsForSoldBy,
    
      showRentedModal,
    rentedByChoice,
    selectedRentedByAgent,
    rentedDate,
    availableAgentsForRentedBy,
    loadingAgentsForRentedBy,
    openRentedModal,
    closeRentedModal,
    selectRentedBy,
    markAsRented,
        addPersonType,
   revertFromRented,


    showOtherCompanyModal,
  otherCompanyData,
  submittingOtherCompany,
  otherCompanyType,
  openOtherCompanyModal,
  closeOtherCompanyModal,
  submitOtherCompany,
  submittedOtherCompany,
   canApproveListings,
  approveListing,
  openRejectFromDetailsModal,
  confirmRejectListing,
  showRejectDetailsModal,
  rejectReasonDetails,
  rejectingListing,

  showOIAgentSelection,
    showAToAModal,
    aToAData,
    submittingATO,
    aToAType,
    
    // متغيرات الإيجار
    showOIAgentSelectionRent,
    selectedRentedByAgent,
    availableAgentsForRentedBy,
    
    // دوال البيع
    openOIAgentSelection,
    backToOIAOptions,
    markAsSoldByOIAgent,
    openAToAModalForSale,
    submitAToA,
    closeAToAModal,
    
   
    openOIAgentSelectionRent,
    backToOIAOptionsRent,
    markAsRentedByOIAgent,
    openAToAModalForRent,
    submitAToAForRent,
   hasRejectionReason,formatRejectionDate ,rejectionDetails, needsApproval, plotSizeLabel, hidesBedsBaths,
  isBuildingProperty, floorsLabel,
    internalUpdates,
  newUpdateText,
  submittingUpdate,
  loadingUpdates,
  canViewInternalUpdates,
  canAddInternalUpdate,
  fetchInternalUpdates,
  submitInternalUpdate,
  deleteInternalUpdate,
  canDeleteUpdate,
  approvedViewings,
  loadingApprovedViewings,
  canViewPropertyViewings,
  fetchApprovedViewings,
  sidebarHasExtraWidgets,
     showHistoryModal,
    historyData,
    loadingHistory,
    canViewHistory,
    openHistoryModal,
    fetchHistory,
    getHistoryIcon,
    };
  },

  methods: {
    handleChatWithAgentClick() {
      this.openChatWithAgentFromStorage();
      this.closeActionsDropdown();
    },
    openChatWithAgentFromStorage() {
      let parsedUser = null;
      try {
        const userData = localStorage.getItem('user');
        parsedUser = userData ? JSON.parse(userData) : null;
      } catch (_) {
        parsedUser = null;
      }
      if (!parsedUser) {
        Swal.fire({ title: 'Please log in', text: 'You need to be logged in to start a chat.', icon: 'info' });
        return;
      }
      if (!window.__openPropertyChat) {
        Swal.fire({ title: 'Error', text: 'Chat is not available.', icon: 'info' });
        return;
      }
      try {
        const p = this.property?.value ?? this.property;
        const raw = sessionStorage.getItem('propertyChatAgent');
        const listingId = sessionStorage.getItem('propertyChatListingId');
        const contextRaw = sessionStorage.getItem('propertyChatContext');
        if (raw) {
          const agent = JSON.parse(raw);
          const storedContext = contextRaw ? JSON.parse(contextRaw) : {};
          const liveContext = p ? {
            propertyId: p.id ?? null,
            title: p.title || p.name || p.reference_number || p.reference || `Property #${p.id ?? ''}`,
            reference: p.reference_number || p.reference || p.ref_no || p.unit_ref || '',
            location: [p?.project?.name, p?.area?.title || p?.area?.name].filter(Boolean).join(' - '),
            price: p?.price !== undefined && p?.price !== null && p?.price !== ''
              ? `${Number(String(p.price).replace(/,/g, '')).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${p?.currency || 'AED'}`
              : '',
          } : {};
          const mergedContext = { ...storedContext, ...liveContext };
          window.__openPropertyChat(agent, listingId ? parseInt(listingId, 10) : (p?.id ?? null), mergedContext);
          return;
        }
        if (!p?.agent) {
          Swal.fire({ title: 'No agent', text: 'This property has no agent assigned.', icon: 'info' });
          return;
        }
        window.__openPropertyChat(
          { id: p.agent.id, name: p.agent.name || p.agent.email, email: p.agent.email, avatar: p.agent.avatar_url || p.agent.avatar || null },
          p.id ?? null,
          {
            propertyId: p.id ?? null,
            title: p.title || p.name || p.reference_number || `Property #${p.id ?? ''}`,
            reference: p.reference_number || p.reference || '',
            location: [p?.project?.name, p?.area?.title || p?.area?.name].filter(Boolean).join(' - '),
            price: p?.price !== undefined && p?.price !== null && p?.price !== ''
              ? `${Number(String(p.price).replace(/,/g, '')).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${p?.currency || 'AED'}`
              : '',
          }
        );
      } catch (_) {
        Swal.fire({ title: 'Error', text: 'Could not open chat.', icon: 'info' });
      }
    },
  },
  beforeUnmount() {
    this.cleanup();
  }
};


</script>

<style scoped>
.property-actions-accordion {
  width: 100%;
  margin: 0;
  padding: 0;
  font-family: Montserrat, sans-serif;
}

.sidebar-section--property-actions {
  width: 100%;
  margin: 0;
  padding: 0;
}

.property-actions-accordion__header {
  width: 100%;
  min-height: 44px;
  display: grid;
  grid-template-columns: 1fr 20px;
  align-items: center;
  gap: 8px;
  padding: 12px 16px;
  margin: 0;
  border: none !important;
  border-radius: 999px;
  background: var(--color-primary) !important;
  color: #ffffff !important;
  font-family: Montserrat, sans-serif;
  font-size: 14px;
  font-weight: 600;
  line-height: 1.3;
  cursor: pointer;
  box-sizing: border-box;
  -webkit-tap-highlight-color: transparent;
  appearance: none;
}

.property-actions-accordion__header:hover,
.property-actions-accordion__header:focus,
.property-actions-accordion__header:active {
  background-color: var(--color-primary-hover) !important;
  color: #ffffff !important;
  outline: none;
}

.property-actions-accordion.is-open .property-actions-accordion__header {
  border-radius: 999px;
  background: var(--color-primary) !important;
  color: #ffffff !important;
}

.property-actions-accordion__title {
  grid-column: 1 / -1;
  grid-row: 1;
  text-align: center;
  color: #ffffff !important;
  pointer-events: none;
}

.property-actions-accordion__chevron {
  grid-column: 2;
  grid-row: 1;
  justify-self: end;
  font-size: 16px;
  line-height: 1;
  color: #ffffff !important;
  transition: transform 0.2s ease;
}

.property-actions-accordion__chevron.is-up {
  transform: rotate(180deg);
}

.property-actions-accordion__body {
  width: 100%;
  margin: 0;
  padding: 0;
  background: #ffffff;
  border-radius: 0 0 8px 8px;
  overflow: hidden;
  box-sizing: border-box;
}

.property-actions-accordion__body :deep(.property-actions-menu--dropdown) {
  padding: 0;
  margin: 0;
  width: 100%;
}

.agent-sidebar-card--actions-open :deep(.property-actions-menu--dropdown .property-actions-menu__item) {
  padding: 10px 12px;
  font-size: 12px;
  min-height: 34px;
}

.agent-sidebar-card--actions-open :deep(.property-actions-menu--dropdown .property-actions-menu__item i) {
  font-size: 15px;
}

.agent-sidebar-card--actions-open {
  height: auto !important;
  overflow: visible !important;
  max-height: none !important;
}

.sidebar-sticky-container--actions-open {
  max-height: none !important;
  overflow: visible !important;
}

.sidebar-sticky-container--actions-open .sidebar-approved-viewings {
  margin-top: 12px;
}


.modal-content {
  max-width: 500px;
  width: 90%;
}

.form-group {
  margin-bottom: 16px;
}

.form-label {
  display: block;
  margin-bottom: 6px;
  font-weight: 600;
  color: #333;
  font-size: 13px;
}

.form-select,
.form-control {
  width: 100%;
  padding: 10px 12px;
  border: 1px solid #e9ecef;
  border-radius: 6px;
  font-size: 13px;
  transition: border-color 0.3s ease;
}

.form-select:focus,
.form-control:focus {
  outline: none;
  border-color: var(--color-primary);
  box-shadow: 0 0 0 3px rgba(11, 7, 54, 0.1);
}

@media (max-width: 768px) {
  .dropdown-backdrop-mobile {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 9999;
  }
}

.agent-sidebar-card {
  position: relative;
  overflow: visible !important;
  top: 0;
}

.sidebar-section {
  position: relative;
  overflow: visible !important;
}

@media (max-width: 768px) {
.property-content {
padding:0px !important;
}
}

.agent-sidebar-card {
  transition: min-height 0.2s ease;
}

.agent-sidebar-card--actions-open {
  overflow: visible !important;
  max-height: none !important;
}

.dropdown-item-btn {
  padding: 8px 0;
  border-bottom: 1px solid #f0f0f0;
}

.dropdown-item-btn:last-child {
  border-bottom: none;
}

.dropdown-item {
  padding: 10px 12px;
  width: 100%;
  border: none;
  background: none;
  cursor: pointer;
  transition: all 0.2s ease;
  border-radius: 6px;
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
}

.dropdown-item:hover:not(.approved-info):not(.pending-info) {
  background-color: #f8f9fa;
}

.dropdown-item.approved-info {
  background: #e8f5e9;
  color: #2e7d32;
  cursor: default;
}
.dropdown-item.approved-info.viewing {
align-items: flex-start;
    flex-direction: column;
    margin-inline-start: 5px;

}
.dropdown-item.approved-info.viewing div::first{
 display:flex;
 gap:8px;
}
.dropdown-item.pending-info {
  background: #fff3e0;
  color: #f57c00;
  cursor: default;
}

.text-success {
  color: #28a745 !important;
}

.text-warning {
  color: #ffc107 !important;
}

.text-muted {
  color: #6c757d !important;
}

.request-time {
  font-size: 11px;
  opacity: 0.7;
  margin-top: 2px;
}

.dropdown-item:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.btn-cancel-small {
  opacity: 0.7;
  transition: opacity 0.2s ease;
}

.btn-cancel-small:hover {
  opacity: 1;
  transform: scale(1.1);
}

.btn-cancel-small:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.request-status-badge {
  padding: 2px 8px;
  border-radius: 12px;
  font-size: 11px;
  font-weight: 600;
}

.request-status-badge.pending {
  background: rgba(255, 193, 7, 0.1);
  color: #ffc107;
}

.request-status-badge.approved {
  background: rgba(40, 167, 69, 0.1);
  color: #28a745;
}

.request-status-badge.rejected {
  background: rgba(220, 53, 69, 0.1);
  color: #dc3545;
}
.loading-spinner-small {
  display: inline-block;
  width: 16px;
  height: 16px;
  border: 2px solid #f3f3f3;
  border-top: 2px solid #0B0736;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin-left: 8px;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

/* ── Full-width Property Show (Figma desktop) ── */
.ps-page:not(.ps-page--mobile) {
  width: 100%;
  max-width: none;
  background: #fff;
  padding: 12px 0 24px;
}

/* Shared width shell — gallery and cards share identical left/right edges */
.ps-shell:not(.ps-shell--mobile) {
  width: 100%;
  max-width: 100%;
  margin: 0 auto;
  padding: 0 20px;
  box-sizing: border-box;
}

.ps-shell--mobile {
  width: 100%;
  padding: 0;
}

.ps-gallery-band {
  width: 100%;
  background: transparent;
  padding: 0 0 16px;
  margin: 0;
  border-radius: 0;
  box-sizing: border-box;
}

/* Same columns as gallery: main under hero, Property Action under small images */
.ps-layout:not(.ps-layout--mobile) {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(340px, 420px);
  gap: 12px;
  align-items: stretch;
  width: 100%;
  padding: 0;
  margin: 0;
  box-sizing: border-box;
}

.ps-layout--mobile {
  display: block;
  padding: 0;
}

.ps-main {
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.ps-main > .property-content {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.ps-aside {
  min-width: 0;
  width: 100%;
  align-self: stretch;
  display: flex;
  flex-direction: column;
  position: relative;
}

/* One page/modal scroll — no nested column scrollers */
.property-show-inner:not(.property-show-inner--mobile) {
  overflow: visible !important;
  height: auto !important;
  max-height: none !important;
}

.property-show-inner:not(.property-show-inner--mobile) .ps-page,
.property-show-inner:not(.property-show-inner--mobile) .ps-shell,
.property-show-inner:not(.property-show-inner--mobile) .ps-layout,
.property-show-inner:not(.property-show-inner--mobile) .ps-main,
.property-show-inner:not(.property-show-inner--mobile) .property-content {
  overflow: visible !important;
  max-height: none !important;
  height: auto !important;
}

.property-show-inner:not(.property-show-inner--mobile) .ps-aside {
  overflow: visible !important;
  max-height: none !important;
  align-self: stretch;
}

.ps-card {
  background: #fff;
  border: 1px solid #e8e8ee;
  border-radius: 16px;
  padding: 20px 22px;
  box-shadow: 0 1px 3px rgba(11, 7, 54, 0.04);
}

.ps-card__heading {
  margin: 0 0 10px;
  font-size: 14px;
  font-weight: 700;
  color: var(--color-text, #0b0736);
  line-height: 1.3;
}

.ps-info-card__top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 0;
}

.ps-info-card__identity {
  min-width: 0;
  flex: 1;
}

.ps-info-card__title {
  margin: 0;
  font-size: 16px;
  font-weight: 700;
  color: var(--color-text, #0b0736);
  line-height: 1.35;
}

.ps-info-card__location {
  margin: 6px 0 0;
  font-size: 13px;
  font-weight: 400;
  color: #8b8b9a;
  line-height: 1.4;
}

.ps-info-card__price-wrap {
  text-align: right;
  flex-shrink: 0;
  padding-top: 1px;
}

.ps-info-card__price {
  margin: 0;
  font-size: 18px;
  font-weight: 700;
  color: var(--color-text, #0b0736);
  line-height: 1.25;
  white-space: nowrap;
}

.ps-info-card__period {
  display: inline-block;
  margin-left: 6px;
  font-size: 12px;
  font-weight: 600;
  color: #8b8b9a;
}

.ps-info-card__equiv {
  margin: 4px 0 0;
  font-size: 11px;
  color: #8b8b9a;
}

.ps-info-card__divider {
  height: 1px;
  background: #ececf0;
  margin: 16px 0;
  border: 0;
}

.ps-specs-grid {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 12px;
}

@media (max-width: 1200px) {
  .ps-specs-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

.ps-spec-tile {
  background: #fff;
  border: 1px solid #e6e6ec;
  border-radius: 12px;
  padding: 12px 14px;
  min-height: 64px;
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 6px;
}

.ps-spec-tile__label {
  font-size: 11px;
  font-weight: 500;
  color: #9a9aa8;
  line-height: 1.2;
}

.ps-spec-tile__value {
  font-size: 13px;
  font-weight: 700;
  color: var(--color-text, #0b0736);
  line-height: 1.3;
  word-break: break-word;
}

.ps-features {
  margin-top: 20px;
}

.ps-feature-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.ps-feature-pill {
  display: inline-flex;
  align-items: center;
  padding: 8px 14px;
  border-radius: 999px;
  border: 1px solid #e0e0e6;
  background: #fff;
  color: var(--color-text, #0b0736);
  font-size: 12px;
  font-weight: 500;
  line-height: 1.2;
}

.ps-notes-text {
  margin: 0;
  font-size: 14px;
  line-height: 1.6;
  color: #4b5563;
  white-space: pre-wrap;
}

.ps-payment-card :deep(.pd-card) {
  background: transparent;
  box-shadow: none;
  padding: 0;
}

.ps-payment-card :deep(.pd-card-head),
.ps-payment-card :deep(.pd-card-title),
.ps-payment-card :deep(.pd-title-accent) {
  display: none;
}

.ps-side-card__head {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  margin-bottom: 14px;
}

.ps-side-card__icon {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: rgba(var(--color-primary-rgb), 0.1);
  color: var(--color-primary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  font-size: 18px;
}

.ps-side-card__title {
  margin: 0;
  font-size: 15px;
  font-weight: 700;
  color: #0b0736;
}

.ps-side-card__hint {
  margin: 2px 0 0;
  font-size: 12px;
  color: #9ca3af;
}

.ps-side-card__empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 28px 12px;
  color: #9ca3af;
  text-align: center;
  font-size: 13px;
}

.ps-side-card__empty i {
  font-size: 36px;
  color: rgba(var(--color-primary-rgb), 0.45);
}

.ps-side-card__btn {
  width: auto;
  margin-top: 10px;
  border: none;
  border-radius: 999px;
  background: var(--color-primary);
  color: #fff;
  font-size: 13px;
  font-weight: 600;
  padding: 9px 18px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  cursor: pointer;
}

.ps-side-card__btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.ps-comments-compose {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 0;
}

.ps-comments-compose textarea {
  width: 100%;
  font-size: 13px;
  border-radius: 10px;
  resize: vertical;
}

.ps-comments-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
  max-height: none;
  overflow: visible;
  margin-bottom: 8px;
}

.ps-comment-item p {
  margin: 6px 0 0;
  font-size: 13px;
  color: #374151;
  line-height: 1.45;
}

.ps-comment-item__head {
  display: flex;
  align-items: center;
  gap: 8px;
}

.ps-comment-item__head strong {
  display: block;
  font-size: 13px;
  color: #0b0736;
}

.ps-comment-item__head small {
  font-size: 11px;
  color: #9ca3af;
}

.ps-comment-item__avatar {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  object-fit: cover;
}

.ps-aside .agent-sidebar-card.ps-card {
  margin-bottom: 0;
  background: #fff !important;
  border: 1px solid rgba(var(--color-primary-rgb), 0.08) !important;
  border-radius: 14px !important;
  padding: 16px !important;
  box-shadow: none !important;
  margin-top: 0 !important;
  max-height: none !important;
  overflow: visible !important;
}

.ps-aside .sidebar-approved-viewings,
.ps-aside .sidebar-agent-updates-bottom,
.ps-aside .ps-comments-card {
  margin-top: 14px;
}

.ps-aside .agent-sidebar-card.ps-card,
.ps-aside .agent-sidebar-card {
  background: #fff !important;
  backdrop-filter: none !important;
  -webkit-backdrop-filter: none !important;
  border: 1px solid #e8e8ee !important;
  border-radius: 16px !important;
  padding: 18px !important;
  box-shadow: 0 1px 3px rgba(11, 7, 54, 0.04) !important;
  margin-top: 0 !important;
  max-height: none !important;
  overflow: visible !important;
}

.ps-aside .agent-profile {
  display: flex !important;
  align-items: center !important;
  gap: 12px !important;
  margin: 0 0 16px !important;
  padding: 0 0 16px !important;
  border-bottom: 1px solid #ececf0 !important;
  text-align: left !important;
}

.ps-aside .agent-sidebar-avatar {
  width: 52px !important;
  height: 52px !important;
  border-radius: 50% !important;
  object-fit: cover !important;
  border: 2px solid var(--color-primary) !important;
  box-shadow: none !important;
  flex-shrink: 0;
}

.ps-aside .agent-sidebar-info {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 2px;
  min-width: 0;
}

.ps-aside .agent-sidebar-name {
  margin: 0 !important;
  font-size: 14px !important;
  font-weight: 700 !important;
  color: var(--color-text, #0b0736) !important;
  line-height: 1.3 !important;
}

.ps-aside .btn-show-agent-details {
  color: var(--color-primary) !important;
  background: none !important;
  border: none !important;
  padding: 0 !important;
  margin: 0 !important;
  font-size: 12px !important;
  font-weight: 600 !important;
  text-decoration: underline !important;
  text-underline-offset: 2px;
  cursor: pointer;
  text-align: left;
  box-shadow: none !important;
}

.ps-aside .sidebar-section--property-actions {
  margin-top: 0 !important;
  padding-top: 0 !important;
  border: none !important;
}

.ps-aside .property-actions-accordion {
  margin: 0;
}

.ps-aside .property-actions-accordion__header {
  min-height: 46px !important;
  border-radius: 999px !important;
  background: var(--gradient-primary, var(--color-primary)) !important;
  font-size: 14px !important;
  font-weight: 600 !important;
  box-shadow: none !important;
}

.ps-aside .ps-access-row {
  margin: 12px 0 0 !important;
  order: 3;
}

.ps-aside .agent-sidebar-card {
  display: flex;
  flex-direction: column;
}

.ps-aside .agent-profile { order: 1; }
.ps-aside .sidebar-section--property-actions { order: 2; }

.ps-access-row {
  margin-top: 0;
}

.ps-access-pills {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
}

.ps-access-pill {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  min-height: 36px;
  padding: 8px 10px;
  border-radius: 10px;
  border: 1px solid rgba(var(--color-primary-rgb), 0.22);
  background: #fff;
  color: var(--color-text, #0b0736);
  font-size: 12px;
  font-weight: 600;
  line-height: 1.2;
  width: 100%;
  cursor: default;
}

button.ps-access-pill {
  cursor: pointer;
}

.ps-access-pill i {
  color: var(--color-primary);
  font-size: 14px;
}

.ps-access-pill--pending {
  color: var(--color-primary);
}

.ps-spec-tile__label {
  color: var(--color-text-muted, #6b7280) !important;
}

.ps-spec-tile__value,
.ps-notes-text,
.ps-side-card__title {
  color: var(--color-text, #0b0736) !important;
}

.ps-feature-pill {
  border-color: rgba(var(--color-primary-rgb), 0.2) !important;
  color: var(--color-text, #0b0736) !important;
}

.ps-side-card__icon {
  background: rgba(var(--color-primary-rgb), 0.1) !important;
  color: var(--color-primary) !important;
}

.ps-side-card__btn {
  background: var(--color-primary) !important;
}

@media (max-width: 1100px) {
  .ps-shell:not(.ps-shell--mobile) {
    padding: 0 12px;
  }

  .gallery-container,
  .ps-layout:not(.ps-layout--mobile) {
    grid-template-columns: minmax(0, 1fr) minmax(320px, 380px);
    gap: 12px;
  }

  .ps-layout:not(.ps-layout--mobile) {
    padding: 0;
  }
}

/* Gallery Styles */
.property-gallery {
  position: relative;
  margin-bottom: 8px;
}

.property-gallery--desktop {
  padding: 0;
  background: transparent;
}

.ps-gallery-band.property-gallery--desktop {
  padding: 0 0 16px;
  background: transparent;
  width: 100%;
}

.ps-shell:not(.ps-shell--mobile) .gallery-container,
.ps-shell:not(.ps-shell--mobile) .ps-layout {
  width: 100%;
}

.gallery-container {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(340px, 420px);
  gap: 12px;
  height: 440px;
}

.gallery-container.is-single {
  grid-template-columns: 1fr;
}

.gallery-container.is-single .main-image {
  object-fit: cover;
}

.main-image-section {
  border-radius: 14px;
  overflow: hidden;
  position: relative;
  cursor: pointer;
  height: 100%;
  background: rgba(var(--color-primary-rgb), 0.06);
}

.main-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
  transition: transform 0.35s ease;
}

.main-image-section:hover .main-image {
  transform: scale(1.02);
}

.gallery-badges {
  position: absolute;
  top: 14px;
  right: 14px;
  z-index: 3;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  justify-content: flex-end;
  max-width: calc(100% - 100px);
  pointer-events: none;
}

.gallery-badge {
  padding: 7px 14px;
  border-radius: 999px;
  background: #ffffff;
  color: #0b0736;
  font-size: 13px;
  font-weight: 600;
  line-height: 1.2;
  box-shadow: 0 2px 10px rgba(11, 7, 54, 0.12);
}

.gallery-nav-btn {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  z-index: 3;
  width: 36px;
  height: 36px;
  border-radius: 50%;
  border: none;
  background: #ffffff;
  color: #0b0736;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0;
  cursor: pointer;
  box-shadow: 0 2px 12px rgba(11, 7, 54, 0.16);
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}

.gallery-nav-btn i {
  font-size: 22px;
  line-height: 1;
}

.gallery-nav-btn:hover {
  transform: translateY(-50%) scale(1.06);
  box-shadow: 0 4px 16px rgba(11, 7, 54, 0.2);
}

.gallery-nav-btn--prev {
  left: 14px;
}

.gallery-nav-btn--next {
  right: 14px;
}

.image-overlay {
  position: absolute;
  left: 16px;
  bottom: 16px;
  z-index: 3;
  background: rgba(255, 255, 255, 0.7);
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  display: flex;
  align-items: center;
  justify-content: flex-start;
  color: #0B0736;
  opacity: 1;
  transform: translateY(0px);
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  padding: 15px;
  gap: 12px;
  min-width: 214px;
  height: 50px;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(11, 7, 54, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.3);
}

.image-overlay i {
  font-size: 28px;
  transition: transform 0.3s ease;
}

.main-image-section:hover .image-overlay i {
  transform: scale(1.1);
}

.image-overlay span {
  font-size: 18px;
  font-weight: 500;
  letter-spacing: 0.5px;
}

.main-image-section:hover .image-overlay {
  opacity: 1;
}

.side-gallery {
  display: flex;
  flex-direction: column;
  gap: 12px;
  height: 100%;
  min-height: 0;
}

.side-gallery__tall {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
  flex: 1.7;
  min-height: 0;
}

.gallery-container.is-side-only-tall .side-gallery__tall {
  flex: 1;
}

.side-gallery__small {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
  flex: 1;
  min-height: 0;
}

.side-image {
  border-radius: 14px;
  overflow: hidden;
  cursor: pointer;
  position: relative;
  height: 100%;
  min-height: 0;
  background: rgba(var(--color-primary-rgb), 0.06);
  border: none;
  transition: transform 0.25s ease;
}

.side-image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.side-image:hover {
  transform: scale(1.015);
}

.side-image.has-view-all {
  cursor: pointer;
}

.view-all-overlay {
  position: absolute;
  inset: 0;
  background: rgba(0, 0, 0, 0.48);
  display: flex;
  align-items: center;
  justify-content: center;
  color: #ffffff;
  transition: background 0.25s ease;
}

.side-image.has-view-all:hover .view-all-overlay {
  background: rgba(0, 0, 0, 0.58);
}

.view-all-content {
  text-align: center;
  padding: 8px;
  background: transparent;
  border-radius: 10px;
}

.view-all-content i {
  font-size: 20px;
  font-weight: 700;
  display: block;
  margin-bottom: 4px;
}

.view-all-content span {
  font-size: 24px;
  font-weight: 700;
  letter-spacing: 0.02em;
  display: block;
  line-height: 1;
}

.view-all-content small {
  font-size: 11px;
  opacity: 0.85;
}

@media (max-width: 1200px) {
  .gallery-container {
    height: 380px;
  }
}

@media (max-width: 992px) {
  .gallery-container,
  .gallery-container,
  .ps-layout:not(.ps-layout--mobile) {
    grid-template-columns: minmax(0, 1fr) minmax(300px, 340px);
  }

  .gallery-container {
    height: 340px;
  }

  .gallery-badge {
    font-size: 12px;
    padding: 6px 12px;
  }

  .gallery-nav-btn {
    width: 32px;
    height: 32px;
  }
}

/* Lightbox Styles */
.lightbox-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.9);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
  padding: 20px;
}

.lightbox-content {
  background: none;
  border-radius: 12px;
  width: 100%;
  max-width: 1200px;
  height: 90vh;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.lightbox-header {
  display: flex;
  /* justify-content: space-between; */
  justify-content: end;
  align-items: center;
  padding: 16px 24px;
  background: none;
  /* border-bottom: 1px solid #e9ecef; */
}

.lightbox-close {
  background: none;
  border: none;
  font-size: 24px;
  cursor: pointer;
  color: #ffffff;
  padding: 8px;
  border-radius: 6px;
  transition: all 0.3s ease;
}

.lightbox-close:hover {
  background: #e9ecef;
  color: #0B0736;
}

.lightbox-counter {
  font-weight: 600;
  color: #0B0736;
}

.lightbox-main {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 20px;
  position: relative;
  height: 400px;
}

.lightbox-nav {
  /* background: rgba(255, 255, 255, 0.9); */
  color: white;
  border: none;
  width: 60px;
  height: 60px;
  /* border-radius: 50%; */
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 30px;
  cursor: pointer;
  transition: all 0.3s ease;
  z-index: 2;
  font-weight: 700;
}

.lightbox-nav:hover:not(:disabled) {
  background: var(--gradient-primary) !important;
  color: #ffffff !important;
}

.lightbox-nav:disabled {
  opacity: 0.3;
  cursor: not-allowed;
}

.lightbox-image-container {
  flex: 1;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0 20px;
}

.lightbox-image {
  max-width: 100%;
  max-height: 100%;
  /* object-fit: contain; */
  border-radius: 8px;
}

.lightbox-thumbnails {
  display: flex;
  gap: 8px;
  padding: 12px 16px;
  background: rgba(0, 0, 0, 0.35);
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  overflow-x: auto;
  overflow-y: hidden;
  scrollbar-width: thin;
  scrollbar-color: rgba(255, 255, 255, 0.45) transparent;
  flex-shrink: 0;
  justify-content: center;
}

.lightbox-thumbnails::-webkit-scrollbar {
  height: 6px;
}

.lightbox-thumbnails::-webkit-scrollbar-thumb {
  background: rgba(255, 255, 255, 0.4);
  border-radius: 4px;
}

.lightbox-thumbnails::-webkit-scrollbar-track {
  background: transparent;
}

.lightbox-thumbnail {
  width: 72px;
  height: 54px;
  border-radius: 6px;
  overflow: hidden;
  cursor: pointer;
  border: 2px solid transparent;
  transition: border-color 0.2s ease, transform 0.2s ease, opacity 0.2s ease;
  flex-shrink: 0;
  opacity: 0.65;
}

.lightbox-thumbnail.active {
  border-color: #ffffff;
  opacity: 1;
}

.lightbox-thumbnail:hover {
  transform: scale(1.05);
  opacity: 1;
}

.lightbox-thumbnail img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

@media (max-width: 768px) {
  /* Mobile lightbox: allow the main image to fill available space */
  .lightbox-content {
    max-width: none;
    height: 100dvh;
    border-radius: 0;
  }

  .lightbox-main {
    height: auto;
    flex: 1 1 auto;
    min-height: 0;
    padding: 12px 0;
  }

  .lightbox-image-container {
    padding: 0;
    min-height: 0;
  }

  .lightbox-image {
    width: 100%;
    height: 100%;
    max-width: none;
    max-height: none;
    object-fit: contain;
    touch-action: auto; /* allow natural tap/drag/zoom behavior */
  }

  .lightbox-nav {
    width: 44px;
    height: 44px;
    font-size: 22px;
  }

  .lightbox-thumbnails {
    padding: 10px 12px;
    gap: 6px;
  }

  .lightbox-thumbnail {
    width: 58px;
    height: 44px;
  }
}

/* Property Content Styles */
.property-content {
  /* Keep transparent background while avoiding an empty ruleset warning. */
  background: transparent;
}

.location-section {
  padding-bottom: 20px;
  border-bottom: 1px solid #e9ecef;
}

.p-24{
  padding: 24px !important;
}

.location-breadcrumb {
  display: flex;
  align-items: center;
  margin-bottom: 12px;
  flex-wrap: wrap;
}

.location-item {
  font-size: 14px;
  color: #6c757d;
  padding: 4px 8px;
  border-radius: 6px;
  transition: all 0.3s ease;
}

.location-breadcrumb i {
  color: #6c757d;
  font-size: 16px;
}

.property-categories {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
  margin-top: 16px;
}

.category-tag {
  padding: 8px 16px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  background: var(--gradient-primary) !important;
  color: #ffffff !important;
}

.property-main-info:first {
margin-top: 20px;
}
.property-main-info {
  padding: 30px;
  margin-bottom: 20px;
  border-radius: 12px;
  border: 1px solid #e9ecef;
  background-color: #ffffff;
}

.price-main {
  margin-bottom: 8px;
}

.property-price {
  font-size: 24px !important;
  font-weight: 800;
  color: #0B0736;
  margin: 0 0 6px 0 !important;
  line-height: 1;
  display: flex;
  align-items: baseline;
  flex-wrap: wrap;
  gap: 8px;
}

.property-price__period {
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: #5b21b6;
  background: #f3e8ff;
  border-radius: 999px;
  padding: 3px 8px;
  line-height: 1.2;
}

.property-price__equiv {
  margin: 0 0 12px;
  font-size: 13px;
  font-weight: 600;
  color: #6c757d;
}

.property-title {
  font-size: 16px !important;
  font-weight: 600;
  color: #6c757d;
  margin: 0 !important;
  line-height: 1.2;
}

.specs-grid-main {
  display: flex;
  gap: 8px;
  align-items: center;
  justify-content: flex-start;
  margin-top: 12px;
}

.spec-main-item {
  display: flex;
  align-items: center;
  /* background: #f8f9fa; */
  /* border-radius: 8px; */
  padding: 8px 12px;
  /* border: 1px solid #e9ecef; */
  min-width: 100px;
}

.spec-main-info {
  display: flex;
  flex-direction: column;
  text-align: center;
  gap: 2px;
}

.spec-main-value {
  font-size: 16px;
  font-weight: 700;
  color: #0B0736;
  line-height: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
}

.spec-main-value i {
  font-size: 14px;
  opacity: 0.8;
}

.spec-main-label {
  font-size: 11px;
  color: #6c757d;
  font-weight: 500;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.detailed-info-section {
  padding: 16px;
  margin-bottom: 16px;
  border-radius: 12px;
  border: 1px solid #e9ecef;
  background-color: #ffffff;
}

.info-section {
  margin-bottom: 20px;
}

.section-title {
  font-size: 20px !important;
  font-weight: 600;
  color: #0B0736;
  /* margin-bottom: 12px; */
  padding: 10px 12px;
  /* background: var(--gradient-primary) !important; */
  /* border-radius: 8px; */
}

.info-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 12px 24px;
  margin-bottom: 16px;
}
@media (min-width: 992px) {
    .info-grid[data-v-2967ddc5] {
        grid-template-columns: repeat(3, 1fr);
    }
}

.info-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 10px 12px;
  background: #f8f9fa;
  border-radius: 8px;
  border: 1px solid #e9ecef;
}

/* When .flex-column is added, neutralise the row-mode justify/align so the
   stacked layout actually looks vertical (label on top, value/pills below). */
.info-item.flex-column {
  flex-direction: column !important;
  align-items: flex-start !important;
  justify-content: flex-start !important;
  gap: 8px;
}
.info-item.flex-column .info-value {
  width: 100%;
}

.info-label {
  font-weight: 600;
  color: #555;
  font-size: 13px;
}

.info-value {
  font-weight: 800;
  color: #0B0736;
  font-size: 13px;
}

.description-content {
  background: #f8f9fa;
  padding: 16px;
  border-radius: 8px;
  border: 1px solid #e9ecef;
}

.description-text {
  line-height: 1.6;
  color: #555;
  font-size: 14px;
  margin: 0;
}
.property-show-row {
  align-items: stretch;
  width: 100%;
  max-width: none;
  margin: 0;
}

.property-show-sidebar-col {
  align-self: stretch;
  display: flex;
  flex-direction: column;
  width: 100%;
  max-width: none;
  flex: none;
}

.property-sidebar-spacer {
  width: 100%;
  height: 0;
  flex-shrink: 0;
  pointer-events: none;
}

.property-show-sidebar-col {
  position: relative;
}

/* Pinned while scrolling by syncPropertySidebarPosition() (translateY), not position: sticky —
   the app shell's overflow-x: hidden breaks sticky. */
.sidebar-sticky-container {
  position: relative;
  top: 0;
  z-index: 2;
  width: 100%;
  flex: 0 0 auto;
  align-self: start;
  height: auto;
  max-height: none;
  overflow: visible;
  background: #fff;
  border: none;
  box-shadow: none;
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin-top: 0 !important;
  padding-top: 0 !important;
  box-sizing: border-box;
}

.property-show-inner:not(.property-show-inner--mobile) .ps-aside .agent-sidebar-card.ps-card {
  position: static;
  top: auto;
  z-index: auto;
}

/* Viewings / agent updates shrink when the pinned sidebar is capped to the screen height
   (syncPropertySidebarPosition); only their lists scroll, the agent card never does. */
.sidebar-agent-updates-bottom,
.sidebar-approved-viewings {
  width: 100%;
  margin-top: 0;
  position: relative;
  z-index: 1;
  flex: 0 1 auto;
  min-height: 0;
  display: flex;
  flex-direction: column;
}

/* Thin, primary-colored scrollbars for the pinned sidebar block and its two lists */
.sidebar-sticky-container,
.sidebar-sticky-container :deep(.approved-viewings-panel__list),
.sidebar-sticky-container :deep(.agent-updates-panel__list) {
  scrollbar-width: thin;
  scrollbar-color: rgba(var(--color-primary-rgb), 0.45) transparent;
}

.sidebar-sticky-container::-webkit-scrollbar,
.sidebar-sticky-container :deep(.approved-viewings-panel__list::-webkit-scrollbar),
.sidebar-sticky-container :deep(.agent-updates-panel__list::-webkit-scrollbar) {
  width: 4px;
}

.sidebar-sticky-container::-webkit-scrollbar-track,
.sidebar-sticky-container :deep(.approved-viewings-panel__list::-webkit-scrollbar-track),
.sidebar-sticky-container :deep(.agent-updates-panel__list::-webkit-scrollbar-track) {
  background: transparent;
}

.sidebar-sticky-container::-webkit-scrollbar-thumb,
.sidebar-sticky-container :deep(.approved-viewings-panel__list::-webkit-scrollbar-thumb),
.sidebar-sticky-container :deep(.agent-updates-panel__list::-webkit-scrollbar-thumb) {
  background: rgba(var(--color-primary-rgb), 0.45);
  border-radius: 999px;
}

.sidebar-sticky-container::-webkit-scrollbar-thumb:hover,
.sidebar-sticky-container :deep(.approved-viewings-panel__list::-webkit-scrollbar-thumb:hover),
.sidebar-sticky-container :deep(.agent-updates-panel__list::-webkit-scrollbar-thumb:hover) {
  background: var(--color-primary);
}

/* Property Action open: don't squeeze them — they sit below the menu and the block scrolls */
.sidebar-sticky-container--actions-open .sidebar-approved-viewings,
.sidebar-sticky-container--actions-open .sidebar-agent-updates-bottom {
  flex-shrink: 0;
}

.sidebar-approved-viewings :deep(.approved-viewings-panel),
.sidebar-agent-updates-bottom :deep(.agent-updates-panel) {
  flex: 0 1 auto;
  min-height: 0;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.sidebar-approved-viewings :deep(.approved-viewings-panel > *),
.sidebar-agent-updates-bottom :deep(.agent-updates-panel > *) {
  flex-shrink: 0;
}

.sidebar-approved-viewings :deep(.approved-viewings-panel .approved-viewings-panel__list),
.sidebar-agent-updates-bottom :deep(.agent-updates-panel .agent-updates-panel__list) {
  flex: 0 1 auto;
  min-height: 40px;
  max-height: 110px;
  overflow-y: auto;
}

/* Compact viewings / agent updates cards in the pinned sidebar only (mobile keeps the full size) */
.sidebar-approved-viewings :deep(.approved-viewings-panel),
.sidebar-agent-updates-bottom :deep(.agent-updates-panel) {
  padding: 10px 12px;
  border-radius: 12px;
}

.sidebar-approved-viewings :deep(.approved-viewings-panel__head),
.sidebar-agent-updates-bottom :deep(.agent-updates-panel__head) {
  margin-bottom: 6px;
}

.sidebar-approved-viewings :deep(.approved-viewings-panel__title-row),
.sidebar-agent-updates-bottom :deep(.agent-updates-panel__title-row) {
  gap: 8px;
  font-size: 13px;
}

.sidebar-approved-viewings :deep(.approved-viewings-panel__title-row i),
.sidebar-agent-updates-bottom :deep(.agent-updates-panel__title-row i) {
  width: 26px;
  height: 26px;
  border-radius: 8px;
  font-size: 14px;
}

.sidebar-approved-viewings :deep(.approved-viewings-panel__hint),
.sidebar-agent-updates-bottom :deep(.agent-updates-panel__hint) {
  display: none;
}

.sidebar-approved-viewings :deep(.approved-viewings-panel__state),
.sidebar-agent-updates-bottom :deep(.agent-updates-panel__state) {
  padding: 6px;
}

.sidebar-agent-updates-bottom :deep(.agent-updates-panel__composer) {
  margin-bottom: 6px;
}

.sidebar-agent-updates-bottom :deep(.agent-updates-panel__input),
.sidebar-agent-updates-bottom :deep(.agent-updates-panel__input:focus),
.sidebar-agent-updates-bottom :deep(.agent-updates-panel__input:active) {
  height: 34px;
  padding: 6px 10px 2px;
  border: none !important;
  border-color: transparent !important;
  box-shadow: none !important;
  outline: none !important;
  background: transparent !important;
}

.sidebar-agent-updates-bottom :deep(.agent-updates-panel__item) {
  padding: 6px;
}

.sidebar-sticky-container.is-sidebar-fixed,
.sidebar-sticky-container.is-sidebar-fixed.is-sidebar-at-bottom {
  overflow: visible !important;
  max-height: none !important;
}

.sidebar-sticky-container .agent-sidebar-card {
  max-height: none;
  overflow: visible !important;
  flex-shrink: 0;
}

.sidebar-sticky-container.is-sidebar-fixed .agent-sidebar-card {
  box-shadow: 0 8px 28px rgba(11, 7, 54, 0.12);
  background-color: #fff;
}

/* Agent Sidebar Card - Improved Styles */
.agent-sidebar-card {
    background: rgba(255, 255, 255, 0.05);
    backdrop-filter: blur(40px);
  border-radius: 20px;
  padding: 16px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
  border: 1px solid #e9ecef;
  position: relative;
  width: 100%;
  box-sizing: border-box;
  overflow: visible;
  scrollbar-width: thin;
  scrollbar-color: #c1c1c1 transparent;
  margin-top: 20px;
}
.agent-sidebar-card::before {
  content: none;
}

.ps-aside .agent-sidebar-card.ps-card {
  background: #fff !important;
  backdrop-filter: none !important;
  -webkit-backdrop-filter: none !important;
  border: 1px solid #e8e8ee !important;
  border-radius: 16px !important;
  padding: 18px !important;
  box-shadow: 0 1px 3px rgba(11, 7, 54, 0.04) !important;
  margin-top: 0 !important;
  max-height: none !important;
  overflow: visible !important;
}

.agent-sidebar-card::-webkit-scrollbar {
  width: 6px;
}

.agent-sidebar-card::-webkit-scrollbar-track {
  background: transparent;
}

.agent-sidebar-card::-webkit-scrollbar-thumb {
  background-color: #c1c1c1;
  border-radius: 3px;
}

.agent-sidebar-card::-webkit-scrollbar-thumb:hover {
  background-color: #a8a8a8;
}

/* Agent Profile - Improved Styles */
.agent-profile {
  display: flex;
  align-items: start;
  gap: 12px;
  margin-bottom: 16px;
  padding-bottom: 16px;
  border-bottom: 1px solid #e9ecef;
  text-align: left;
  position: relative;
  z-index: 1;
  pointer-events: auto;
}

.agent-sidebar-avatar {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid var(--color-primary);
}

.agent-sidebar-info {
  width: 100%;
  position: relative;
  z-index: 1;
}

.agent-sidebar-name {
  font-size: 16px;
  font-weight: 700;
  color: #ffffff;
  margin: 0 0 6px 0;
  line-height: 1.3;
}

/* Desktop Figma sidebar: dark glass styles above must not win */
.ps-aside .agent-sidebar-name {
  color: var(--color-text, #0b0736) !important;
  font-size: 14px !important;
  margin: 0 !important;
}

.agent-sidebar-company {
  font-size: 13px;
  color: #ffffff;
  margin: 0 0 10px 0;
  line-height: 1.4;
}

.btn-show-agent-details {
  width: 100%;
  background: none;
  color: #ffffff;
  border: none;
  border-radius: 6px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  gap: 6px;
  padding: 0;
}

.btn-show-agent-details:hover {
  text-decoration: underline;
}

/* Sidebar Sections - Improved Responsive */
.sidebar-section {
  margin-bottom: 16px;
  padding-bottom: 12px;
  /* border-bottom: 1px solid #e9ecef; */
}

.sidebar-section:last-child {
  border-bottom: none;
  margin-bottom: 0;
}

.sidebar-title {
  font-size: 15px;
  font-weight: 700;
  color: #ffffff;
  margin-bottom: 10px;
  padding-bottom: 6px;
  /* border-bottom: 2px solid #0B0736; */
}

/* Unit Display Styles */
.owner-unit-info,
.approved-unit-info {
  background: #f8f9fa;
  padding: 12px;
  border-radius: 8px;
  border: 1px solid #e9ecef;
}

.unit-display {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 6px;
}

.unit-display i {
  font-size: 20px;
  color: #0B0736;
}

.unit-value {
  font-size: 18px;
  font-weight: 700;
  color: #0B0736;
}

.unit-note {
  font-size: 11px;
  color: #28a745;
  margin: 0;
}

.approval-info {
  display: flex;
  align-items: center;
  gap: 6px;
  color: #28a745;
  font-size: 11px;
  font-weight: 600;
}

/* Pending Request Styles */
.pending-request-info {
  background: #fff3cd;
  padding: 12px;
  border-radius: 8px;
  border: 1px solid #ffeaa7;
}

.request-status {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-bottom: 6px;
}

.request-status i {
  color: #856404;
}

.status-text {
  font-weight: 600;
  color: #856404;
  font-size: 13px;
}

.request-details {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.request-date {
  color: #856404;
  font-size: 11px;
}

.btn-cancel-small {
  background: #dc3545;
  color: white;
  border: none;
  border-radius: 4px;
  width: 20px;
  height: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  font-size: 10px;
}

/* Owner Info Display */
.owner-info-direct,
.approved-owner-info {
  background: #f8f9fa;
  padding: 12px;
  border-radius: 8px;
  border: 1px solid #e9ecef;
}

.info-display {
  margin-bottom: 10px;
}

.info-item-sidebar {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-bottom: 6px;
  font-size: 13px;
}

.info-item-sidebar i {
  color: #0B0736;
  width: 14px;
}

.btn-show-owner-modal {
  width: 100%;
  padding: 8px;
  background: var(--gradient-primary) !important;
  color: #ffffff !important;
  border: none;
  border-radius: 6px;
  font-size: 13px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  transition: all 0.3s ease;
}

.btn-show-owner-modal:hover {
  background: #0056b3;
}

/* Request Section Styles */
.request-section {
  text-align: center;
}

.btn-sidebar {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 10px 12px;
  border: none;
  border-radius: 6px;
  font-weight: 600;
  font-size: 13px;
  cursor: pointer;
  transition: all 0.3s ease;
  width: 100%;
}

.btn-request-unit {
  background: var(--gradient-primary) !important;
  color: #ffffff !important;
}

.btn-request-owner {
  background: var(--gradient-primary) !important;
  color: #ffffff !important;
}

.btn-sidebar:hover {
  transform: translateY(-1px);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
}

/* Cannot Request Styles */
.cannot-request-info {
  background: #f8d7da;
  padding: 12px;
  border-radius: 8px;
  border: 1px solid #f5c6cb;
}

.cannot-request-status {
  display: flex;
  align-items: center;
  gap: 6px;
}

.cannot-request-status i {
  color: #721c24;
}

.cannot-request-status .status-text {
  color: #721c24;
  font-weight: 600;
  font-size: 13px;
}

/* Shared modal overlay (kept for other property modals) */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.7);
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 99999 !important;
  padding: 20px;
  animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

@keyframes ownerCardIn {
  from {
    transform: translateY(18px) scale(0.98);
    opacity: 0;
  }
  to {
    transform: translateY(0) scale(1);
    opacity: 1;
  }
}

/* Compact owner card — mobile + desktop */
.owner-details-modal-overlay {
  padding: 16px;
  align-items: center;
  background: rgba(17, 10, 28, 0.55);
  backdrop-filter: blur(6px);
}

.owner-card {
  position: relative;
  width: min(400px, 100%);
  max-height: min(86vh, 640px);
  display: flex;
  flex-direction: column;
  background: #fff;
  border: 1px solid var(--color-primary-border, #e7dcec);
  border-radius: 20px;
  overflow: hidden;
  box-shadow: 0 16px 40px rgba(49, 20, 72, 0.14);
  animation: ownerCardIn 0.28s ease;
}

.owner-card__close {
  position: absolute;
  top: 14px;
  right: 14px;
  z-index: 2;
  width: 34px;
  height: 34px;
  padding: 0;
  border: 1px solid var(--color-primary-border, #e7dcec);
  border-radius: 50%;
  background: #fff !important;
  color: var(--color-primary) !important;
  -webkit-text-fill-color: var(--color-primary) !important;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 18px;
  line-height: 1;
  cursor: pointer;
  box-shadow: 0 2px 8px rgba(49, 20, 72, 0.08);
}

.owner-card__close i {
  display: block;
  line-height: 1;
}

.owner-card__close:hover {
  background: var(--color-primary-soft, #f7f2f8) !important;
}

.owner-card__hero {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 20px 52px 16px 16px;
  background: var(--color-primary-soft, #f7f2f8);
  border-bottom: 1px solid var(--color-primary-border, #e7dcec);
  color: #0b0736;
}

.owner-card__avatar {
  width: 48px;
  height: 48px;
  border-radius: 14px;
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: rgba(var(--color-primary-rgb), 0.14);
  border: 1px solid var(--color-primary-border, #e7dcec);
  font-size: 15px;
  font-weight: 800;
  letter-spacing: 0.04em;
  color: var(--color-primary);
}

.owner-card__identity {
  min-width: 0;
}

.owner-card__eyebrow {
  margin: 0 0 2px;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--color-primary);
}

.owner-card__name {
  margin: 0;
  font-size: 17px !important;
  font-weight: 800 !important;
  line-height: 1.25;
  color: #0b0736 !important;
  word-break: break-word;
}

.owner-card__chips {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 8px;
}

.owner-card__chip {
  display: inline-flex;
  align-items: center;
  min-height: 22px;
  padding: 0 9px;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 700;
  line-height: 1;
  background: #fff;
  border: 1px solid var(--color-primary-border, #e7dcec);
  color: var(--color-primary);
}

.owner-card__chip--soft {
  background: #fff;
  color: var(--color-primary);
}

.owner-card__chip--mint {
  background: #ecfdf3;
  border-color: #bbf7d0;
  color: #15803d;
}

.owner-card__chip--warm {
  background: #fff7ed;
  border-color: #fed7aa;
  color: #c2410c;
}

.owner-card__body {
  flex: 1 1 auto;
  min-height: 0;
  overflow-y: auto;
  padding: 14px 14px 6px;
  -webkit-overflow-scrolling: touch;
}

.owner-card__section {
  margin-bottom: 12px;
  padding: 12px;
  background: var(--color-primary-soft, #f7f2f8);
  border: 1px solid var(--color-primary-border, #e7dcec);
  border-radius: 14px;
}

.owner-card__section-title {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0 0 10px;
  font-size: 12px !important;
  font-weight: 700 !important;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--color-primary) !important;
}

.owner-card__section-title i {
  font-size: 15px;
}

.owner-card__rows {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.owner-card__row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 10px 10px;
  background: #fff;
  border: 1px solid #f0eaf6;
  border-radius: 12px;
}

.owner-card__row-text {
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.owner-card__label {
  font-size: 11px;
  font-weight: 500;
  color: #94a3b8;
}

.owner-card__value {
  font-size: 13px;
  font-weight: 700;
  color: #0b0736;
  word-break: break-word;
}

.owner-card__actions {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-shrink: 0;
}

.owner-card__action {
  width: 34px;
  height: 34px;
  border: none;
  border-radius: 50%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 15px;
  cursor: pointer;
  transition: transform 0.15s ease, background 0.15s ease;
}

.owner-card__action:active {
  transform: scale(0.94);
}

.owner-card__action--call {
  background: rgba(var(--color-primary-rgb), 0.12);
  color: var(--color-primary);
}

.owner-card__action--wa {
  background: #e8f8ef;
  color: #16a34a;
}

.owner-card__action--mail {
  background: #fff4e5;
  color: #d97706;
}

.owner-card__meta {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
}

.owner-card__meta--single {
  grid-template-columns: 1fr;
}

.owner-card__meta-item {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 10px;
  background: #fff;
  border: 1px solid #f0eaf6;
  border-radius: 12px;
}

.owner-card__meta-item span {
  font-size: 10px;
  font-weight: 600;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: #94a3b8;
}

.owner-card__meta-item strong {
  font-size: 13px;
  font-weight: 700;
  color: #0b0736;
  word-break: break-word;
}

.owner-card__docs {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
}

.owner-card__doc {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  min-height: 40px;
  padding: 0 10px;
  border: 1px solid var(--color-primary-border, #e7dcec);
  border-radius: 999px;
  background: #fff;
  color: var(--color-primary);
  font-size: 12px;
  font-weight: 700;
  cursor: pointer;
}

.owner-card__doc i {
  font-size: 15px;
}

.owner-card__doc:hover {
  background: rgba(var(--color-primary-rgb), 0.08);
}

.owner-card__footer {
  padding: 12px 14px 14px;
  border-top: 1px solid #f0eaf6;
  background: #fff;
}

.owner-card__done {
  box-sizing: border-box;
  width: 100%;
  min-height: 44px;
  height: auto;
  margin: 0;
  padding: 12px 18px !important;
  border: 1px solid var(--color-primary-border, #e7dcec) !important;
  border-radius: 12px !important;
  background: #fff !important;
  color: var(--color-primary) !important;
  -webkit-text-fill-color: var(--color-primary) !important;
  font-size: 14px !important;
  font-weight: 700 !important;
  line-height: 1.2 !important;
  letter-spacing: normal;
  text-align: center !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  white-space: nowrap;
  overflow: visible;
  cursor: pointer;
  box-shadow: none !important;
}

.owner-card__done:hover {
  background: var(--color-primary-soft, #f7f2f8) !important;
}

.owner-card__done:active {
  transform: none;
}

@media (max-width: 768px) {
  .owner-details-modal-overlay {
    padding: 12px;
    align-items: flex-end;
  }

  .owner-card {
    width: 100%;
    max-height: min(88vh, 720px);
    border-radius: 20px 20px 16px 16px;
    margin-bottom: env(safe-area-inset-bottom, 0px);
  }

  .owner-card__hero {
    padding: 18px 52px 14px 14px;
  }

  .owner-card__name {
    font-size: 16px !important;
  }

  .owner-card__meta {
    grid-template-columns: 1fr;
  }
}

/* Keep generic modal pieces for other dialogs in this file */
.modal-header {
  padding: 24px 32px;
  background: var(--gradient-primary);
  color: white;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.header-content {
  display: flex;
  align-items: center;
  gap: 16px;
}

.modal-title {
  margin: 0;
  font-size: 24px;
  font-weight: 600;
  color: white !important;
}

.modal-subtitle {
  margin: 4px 0 0;
  opacity: 0.9;
  font-size: 14px;
}

.modal-close {
  background: rgba(255, 255, 255, 0.2);
  border: none;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  color: white;
  font-size: 20px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.3s;
}

.modal-body {
  padding: 32px;
  flex: 1;
  overflow-y: auto;
}

.modal-footer {
  padding: 24px 32px;
  border-top: 1px solid #eaeaea;
  display: flex;
  justify-content: flex-end;
}

.btn-close-modal {
  padding: 12px 32px;
  background: var(--gradient-primary) !important;
  color: #fff !important;
  border: none;
  border-radius: 999px;
  font-size: 15px;
  font-weight: 700;
  cursor: pointer;
}

.info-label {
  font-size: 12px;
  color: #666;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.info-value {
  font-size: 14px;
  color: #333;
  font-weight: 500;
}
.badge {
  padding: 4px 8px;
  border-radius: 16px;
  font-size: 11px;
  font-weight: 600;
}

.badge-primary {
  background: var(--gradient-primary) !important;
  color: #ffffff !important;
}

.badge-success {
  background: #28a745;
  color: white;
}

.badge-warning {
  background: #ffc107;
  color: #212529;
}

.badge-info {
  background: #17a2b8;
  color: white;
}

.badge-light {
  background: #f8f9fa;
  color: #212529;
  border: 1px solid #dee2e6;
}

/* Info Sections in Modal */
.modal-info-section {
  background: white;
  border-radius: 12px;
  border: 1px solid #e9ecef;
  padding: 16px;
  margin-bottom: 12px;
}

.modal-section-title {
  font-size: 16px;
  font-weight: 700;
  color: #0B0736;
  margin-bottom: 12px;
  display: flex;
  align-items: center;
}

.modal-info-grid {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.modal-info-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 10px 12px;
  background: #f8f9fa;
  border-radius: 8px;
  border: 1px solid #e9ecef;
  transition: all 0.3s ease;
}

.modal-info-item:hover {
  border-color: var(--color-primary);
  background: white;
}

.modal-info-item.full-width {
  flex-direction: column;
  align-items: flex-start;
  gap: 6px;
}

.modal-info-label {
  display: flex;
  align-items: center;
  gap: 6px;
  font-weight: 600;
  color: #555;
  font-size: 13px;
}

.modal-info-label i {
  color: #0B0736;
  font-size: 14px;
}

.modal-info-value {
  display: flex;
  align-items: center;
  gap: 6px;
  font-weight: 500;
  color: #0B0736;
  font-size: 13px;
}

.address-text {
  line-height: 1.5;
  color: #555;
  font-size: 13px;
}

/* Action Buttons */
.btn-action-small {
  background: none;
  border: none;
  padding: 4px;
  border-radius: 4px;
  cursor: pointer;
  transition: all 0.3s ease;
  font-size: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.btn-call {
  color: #28a745;
}

.btn-call:hover {
  background: rgba(40, 167, 69, 0.1);
}

.btn-whatsapp {
  color: #25D366;
}

.btn-whatsapp:hover {
  background: rgba(37, 211, 102, 0.1);
}

.btn-email {
  color: #007bff;
}

.btn-email:hover {
  background: rgba(0, 123, 255, 0.1);
}

/* Documents Section */
.documents-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 10px;
}

.document-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px;
  background: #f8f9fa;
  border-radius: 8px;
  border: 1px solid #e9ecef;
  transition: all 0.3s ease;
}

.document-item:hover {
  border-color: var(--color-primary);
  transform: translateY(-1px);
}

.document-icon {
  width: 36px;
  height: 36px;
  background: var(--gradient-primary) !important;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #ffffff !important;
  font-size: 16px;
}

.document-info {
  flex: 1;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.document-name {
  font-weight: 600;
  color: #0B0736;
  font-size: 13px;
}

.btn-view-document {
  background: var(--gradient-primary) !important;
  color: #ffffff !important;
  border: none;
  padding: 4px 8px;
  border-radius: 4px;
  font-size: 11px;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-view-document:hover {
  background: #0056b3;
}

/* No Documents */
.no-documents {
  background: #f8f9fa;
  border-radius: 12px;
  border: 2px dashed #dee2e6;
  padding: 30px 16px;
  text-align: center;
}

.no-documents-icon {
  font-size: 36px;
  color: #6c757d;
  margin-bottom: 8px;
}

.no-documents-text {
  color: #6c757d;
  margin: 0;
  font-size: 14px;
}

/* Modal Buttons */
.btn-modal {
  padding: 10px 20px;
  border: none;
  border-radius: 6px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  flex: 1;
  font-size: 13px;
}

.btn-modal-secondary {
  background: #6c757d;
  color: white;
}

.btn-modal-secondary:hover {
  background: #5a6268;
}

.btn-modal-primary {
  background: var(--gradient-primary) !important;
  color: #ffffff !important;
  display: flex;
  align-items: center;
  justify-content: center;
}

.btn-modal-primary:hover {
  background: #0056b3;
}

.modal-footer {
  display: flex;
  gap: 10px;
  padding: 16px 20px;
  border-top: 1px solid #e9ecef;
  background: #f8f9fa;
}

/* Property Actions */
.property-actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
  margin-bottom: 16px;
  justify-content: space-between;
  
}

.btn-action {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 8px 12px;
  border: none;
  border-radius: 6px;
  font-weight: 600;
  font-size: 13px;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-edit {
  background: var(--gradient-primary) !important;
  color: #ffffff !important;
}

.btn-delete {
  background: #dc3545;
  color: white;
}

.btn-action:hover {
  transform: translateY(-1px);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
}

/* General Styles */
.property-title {
  font-size: 18px !important;
  font-weight: 600;
  color: #0B0736;
  margin-bottom: 12px;
  line-height: 1.2;
}

.text-center {
  text-align: center;
}

.spinner-border {
  width: 2rem;
  height: 2rem;
}

.visually-hidden {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}

.full-width {
  grid-column: 1 / -1;
  flex-direction: column !important;
  align-items: left;
}

/* Comments Section Styles */
.comments-section {
  margin-top: 0;
}

.add-comment-form {
  background: white;
  border: 1px solid #e9ecef;
  border-radius: 12px;
  overflow: hidden;
  margin-top: 5px;
}

.form-header {
  padding: 12px 16px;
}

.form-header h5,
.add-comment-label {
  margin: 0;
  color: #0B0736;
  font-size: 16px;
}

.form-body {
  padding: 16px;
}

.comment-input {
  position: relative;
}

.char-counter {
  position: absolute;
  bottom: 6px;
  right: 6px;
  font-size: 11px;
  color: #6c757d;
  background: white;
  padding: 2px 4px;
  border-radius: 4px;
}

.form-actions {
  display: flex;
  justify-content: flex-end;
}

/* Comments List */
.no-comments {
  color: #6c757d;
}

.no-comments-icon {
  font-size: 36px;
  color: #e9ecef;
  margin-bottom: 12px;
}

.comment-item {
  border: 1px solid #e9ecef;
  border-radius: 12px;
  margin-bottom: 12px;
  overflow: hidden;
}

.comment-item.has-replies {
  border-bottom-left-radius: 0;
  border-bottom-right-radius: 0;
}

.comment-main {
  padding: 16px;
}

.comment-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 10px;
}

.user-info {
  display: flex;
  align-items: center;
  gap: 10px;
}

.user-avatar {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  object-fit: cover;
}

.user-avatar.small {
  width: 28px;
  height: 28px;
}

.user-details {
  display: flex;
  flex-direction: column;
}

.user-name {
  font-weight: 600;
  color: #0B0736;
  margin: 0;
  font-size: 13px;
}

.comment-date {
  font-size: 11px;
  color: #6c757d;
}

.comment-body {
  margin-bottom: 10px;
}

.comment-text {
  margin: 0;
  line-height: 1.5;
  color: #555;
  font-size: 13px;
}

.comment-actions {
  display: flex;
  gap: 8px;
}

.btn-action {
  background: none;
  border: none;
  padding: 4px 8px;
  border-radius: 4px;
  font-size: 11px;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 3px;
}

.btn-reply {
  color: #0B0736;
  background: #f8f9fa;
}

.btn-reply:hover {
  background: var(--gradient-primary) !important;
  color: #ffffff !important;
}

.btn-edit {
  color: #28a745;
  background: rgba(40, 167, 69, 0.1);
}

.btn-edit:hover {
  background: #28a745;
  color: white;
}

.btn-delete {
  color: #dc3545;
  background: rgba(220, 53, 69, 0.1);
}

.btn-delete:hover {
  background: #dc3545;
  color: white;
}

/* Reply Form */
.reply-form {
  margin-top: 10px;
  padding: 12px;
  background: #f8f9fa;
  border-radius: 8px;
}

.reply-actions {
  display: flex;
  gap: 6px;
  margin-top: 6px;
}

/* Replies Container */
.replies-container {
  background: #f8f9fa;
  border-top: 1px solid #e9ecef;
  padding: 12px 16px 12px 48px;
}

.reply-item {
  border: 1px solid #e9ecef;
  border-radius: 8px;
  background: white;
  margin-bottom: 8px;
}

.reply-item:last-child {
  margin-bottom: 0;
}

.reply-main {
  padding: 12px;
}

.reply-header {
  margin-bottom: 6px;
}

/* Login Prompt */
.login-prompt .alert {
  margin: 0;
  border-radius: 8px;
  font-size: 13px;
}

.comment-container{
  background: #f8f9fa;
  border-radius: 12px;
  padding: 16px;
  margin-top: 16px;
}

@media (max-width: 768px) {
  .specs-grid-main {
    gap: 6px;
    margin-top: 10px;
  }
  
  .spec-main-item {
    padding: 6px 8px;
    min-width: 80px;
  }
  
  .spec-main-value {
    font-size: 14px;
  }
  
  .spec-main-value i {
    font-size: 12px;
  }
  
  .spec-main-label {
    font-size: 10px;
  }
  
  .property-price {
    font-size: 20px !important;
  }
  
  .property-title {
    font-size: 14px !important;
  }
}

@media (max-width: 480px) {
  .specs-grid-main {
    gap: 4px;
  }
  
  .spec-main-item {
    padding: 4px 6px;
    min-width: 70px;
  }
  
  .spec-main-value {
    font-size: 12px;
  }
  
  .spec-main-label {
    font-size: 9px;
  }
}

/* Improved Responsive Design for Mobile */
@media (max-width: 768px) {
  .property-gallery {
  position: relative;
  height: auto;

}
  .agent-sidebar-card {
    position: relative;
    top: 0;
    margin-bottom: 16px;
    max-height: none;
  }

  .agent-sidebar-card--actions-open {
    overflow: visible !important;
    max-height: none !important;
    height: auto;
  }

  .sidebar-sticky-container--actions-open {
    overflow: visible !important;
    max-height: none !important;
  }
  
  .agent-profile {
    flex-direction: row;
    text-align: left;
    gap: 10px;
  }
  
  .agent-sidebar-avatar {
    width: 50px;
    height: 50px;
  }
  
  .agent-sidebar-info {
    flex: 1;
  }
  
  .agent-sidebar-name {
    font-size: 14px;
    margin-bottom: 4px;
  }
  
  .agent-sidebar-company {
    font-size: 12px;
    margin-bottom: 6px;
  }
  
  .btn-show-agent-details {
    font-size: 12px;
  }
  
  .sidebar-title {
    font-size: 14px;
  }

  .property-gallery--desktop {
    padding: 12px 12px 0;
  }

  .gallery-container {
    grid-template-columns: 1fr;
    grid-template-rows: 240px auto;
    min-height: 0;
    height: auto;
  }

  .gallery-container.is-single {
    grid-template-rows: 280px;
  }

  .main-image-section {
    min-height: 240px;
  }

  .side-gallery {
    gap: 8px;
  }

  .side-gallery__tall {
    flex: none;
    height: 120px;
  }

  .side-gallery__small {
    flex: none;
    height: 72px;
  }
  
  .info-grid {
    grid-template-columns: 1fr;
  }
  
  .lightbox-content {
    height: 95vh;
    margin: 8px;
  }
  
  .lightbox-main {
    padding: 8px;
  }
  
  .lightbox-nav {
    width: 36px;
    height: 36px;
    font-size: 18px;
  }
  
  .lightbox-thumbnails {
    padding: 10px 12px;
  }
  
  .lightbox-thumbnail {
    width: 50px;
    height: 40px;
  }
  
  .modal-info-item {
    flex-direction: column;
    align-items: flex-start;
    gap: 6px;
  }
  
  .modal-footer {
    flex-direction: column;
  }
  
  .btn-modal {
    width: 100%;
  }

  .comment-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 6px;
  }
  
  .comment-actions {
    flex-wrap: wrap;
  }
  
  .replies-container {
    padding-left: 16px;
  }
  
  .form-actions {
    justify-content: stretch;
  }
  
  .form-actions .btn {
    width: 100%;
  }
}

@media (max-width: 576px) {
  .agent-sidebar-card {
    padding: 12px;
  }

  .sidebar-section--property-actions {
    width: 100%;
    margin: 0;
  }

  .agent-profile {
    gap: 8px;
  }
  
  .agent-sidebar-name {
    font-size: 13px;
  }
  
  .agent-sidebar-company {
    font-size: 11px;
  }
  
  .sidebar-title {
    font-size: 13px;
  }
  
  .unit-value,
  .info-item-sidebar span {
    font-size: 12px;
  }
  
  .unit-note,
  .approval-info,
  .status-text,
  .request-date,
  .cannot-request-status .status-text {
    font-size: 10px;
  }
  
  .btn-sidebar,
  .btn-show-owner-modal {
    font-size: 12px;
    padding: 8px 10px;
  }

  .gallery-container {
    grid-template-rows: 200px auto;
  }

  .main-image-section {
    min-height: 200px;
  }

  .side-gallery__tall { height: 100px; }
  .side-gallery__small { height: 60px; }
  
  .spec-main-item {
    padding: 8px;
  }
  
  .lightbox-header {
    padding: 10px 12px;
  }
  
  .lightbox-main {
    padding: 4px;
  }
  
  .owner-avatar {
    width: 60px;
    height: 60px;
  }
  
  .owner-name {
    font-size: 18px;
  }
  
  .modal-info-section {
    padding: 12px;
  }
  
  .modal-section-title {
    font-size: 14px;
  }
  body.app-has-video-bg .dashboard-main-body, body.app-has-video-bg .dashboard-main-body-inner{
    padding-right: 0px !important;
  }
  .card .card-body{
    padding-right: 0px !important;
    
  }
}

/* Additional Mobile Optimizations */
@media (max-width: 480px) {
  .agent-sidebar-card {
    padding: 10px;
  }

  .sidebar-section--property-actions {
    width: 100%;
    margin: 0;
  }
  
  .agent-sidebar-name {
    font-size: 12px;
  }
  
  .agent-sidebar-company {
    font-size: 10px;
  }
  
  .btn-show-agent-details {
    font-size: 11px;
  }
  
  .sidebar-title {
    font-size: 12px;
    margin-bottom: 8px;
  }
}

/* Tablet sidebar */
@media (min-width: 769px) and (max-width: 1199px) {
  .property-show-sidebar-col {
    margin-top: 0;
  }

  .sidebar-sticky-container {
    gap: 10px;
    top: 0;
  }

  .sidebar-sticky-container .agent-sidebar-card {
    margin-top: 0;
    padding: 12px;
    flex-shrink: 0;
  }

  .sidebar-section--property-actions {
    width: 100%;
    margin: 0;
  }

  .agent-profile {
    margin-bottom: 12px;
    padding-bottom: 12px;
  }

  .agent-sidebar-name {
    font-size: 14px;
    line-height: 1.25;
    word-break: break-word;
  }

  .btn-show-agent-details {
    font-size: 11px;
  }

  .request-actions-grid {
    grid-template-columns: 1fr 1fr;
    gap: 8px;
  }

  .request-actions-grid .approved-info {
    padding: 7px 6px;
    min-width: 0;
  }

  .request-actions-grid .info-display {
    flex-direction: column;
    gap: 4px;
    text-align: center;
  }

  .request-actions-grid .info-value {
    font-size: 10px;
    line-height: 1.2;
    word-break: break-word;
  }

  .property-actions-accordion__header {
    font-size: 13px;
    padding: 10px 12px;
  }

  .agent-sidebar-card--actions-open {
    overflow: visible !important;
    max-height: none !important;
    height: auto;
  }

  .sidebar-sticky-container--has-widgets .approved-viewings-panel__list,
  .sidebar-sticky-container--has-widgets .agent-updates-panel--under-agent .agent-updates-panel__list {
    max-height: none;
    overflow: visible;
  }
}

@media (min-width: 992px) and (max-width: 1199px) {
  .sidebar-sticky-container.is-sidebar-fixed {
    max-height: none;
  }
}

/* Enhanced Scroll Behavior */
@media (min-width: 769px) {
  .agent-sidebar-card {
    transition: all 0.3s ease;
  }
  
  .agent-sidebar-card.scrolling {
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
  }
}

@media (max-width: 768px) {
  .property-main-info {
    margin-bottom: 12px;
  }
  
  .info-section {
    margin-bottom: 16px;
  }
  
  .location-section {
    padding-bottom: 12px;
    margin-bottom: 12px;
  }
  
  .property-categories {
    gap: 4px;
    margin-top: 10px;
  }
  
  .category-tag {
    padding: 4px 8px;
    font-size: 10px;
  }
  
  .lightbox-content {
    margin: 4px;
    height: 95vh;
  }
  
  .lightbox-header {
    padding: 10px 12px;
  }
  
  .lightbox-main {
    padding: 6px;
  }
  
  .lightbox-thumbnails {
    padding: 8px 10px;
  }
}

@media (max-width: 768px) and (orientation: landscape) {
  .gallery-container {
    grid-template-rows: 150px auto;
  }

  .main-image-section {
    min-height: 150px;
  }

  .side-gallery__tall { height: 80px; }
  .side-gallery__small { height: 50px; }
  
  .agent-sidebar-card:not(.agent-sidebar-card--actions-open) {
    max-height: 80vh;
  }
}
.btn-pdf {
  background: #dc3545;
  color: white;
}

.btn-pdf:hover {
  background: #c82333;
  transform: translateY(-1px);
  box-shadow: 0 2px 8px rgba(220, 53, 69, 0.3);
}
.btn-sidebar.btn-pdf {
  background: #dc3545;
  color: white;
  border: none;
  width: 100%;
  padding: 12px;
  font-size: 14px;
  font-weight: 600;
}

.btn-sidebar.btn-pdf:hover {
  background: #c82333;
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(220, 53, 69, 0.3);
}

@media print {
  .pdf-header {
    background: var(--gradient-primary) !important;
    color: #fff !important;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }
  
  .pdf-section {
    page-break-inside: avoid;
  }
  
  .pdf-image {
    max-width: 100% !important;
    height: auto !important;
  }
}
/* Sold Out / Rented option cards */
.sold-out-options {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.option-card {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 14px 16px;
  border: 1px solid #e8edf3;
  border-radius: 14px;
  cursor: pointer;
  transition: border-color 0.2s ease, background 0.2s ease, box-shadow 0.2s ease, transform 0.15s ease;
  background: #fff;
}

.option-card:hover {
  border-color: #c4b5fd;
  background: linear-gradient(135deg, #faf8fc 0%, #f8fafc 100%);
  transform: translateY(-1px);
  box-shadow: 0 8px 22px rgba(var(--color-primary-rgb), 0.12);
}

.option-icon {
  width: 46px;
  height: 46px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 20px;
  color: var(--color-primary);
  background: rgba(var(--color-primary-rgb), 0.1);
  flex-shrink: 0;
}

.option-card:nth-child(2) .option-icon {
  color: #0b0736;
  background: rgba(11, 7, 54, 0.08);
}

.option-content {
  flex: 1;
  min-width: 0;
}

.option-content h6 {
  margin: 0 0 3px;
  font-size: 15px !important;
  font-weight: 600;
  color: #0f172a;
  line-height: 1.3;
}

.option-content p {
  margin: 0;
  font-size: 12.5px;
  color: #64748b;
  line-height: 1.4;
}

.option-arrow {
  color: #94a3b8;
  font-size: 22px;
  flex-shrink: 0;
  transition: color 0.2s ease, transform 0.2s ease;
}

.option-card:hover .option-arrow {
  color: var(--color-primary);
  transform: translateX(3px);
}
.request-actions-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
}

.request-action-item {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.btn-request-compact {
display: flex;
    flex-direction: row;
    align-items: center;
    gap: 6px;
    padding: 8px;
    background: var(--gradient-primary) !important;
    color: #ffffff !important;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s 
ease;
    width: 100%;
    /* min-height: 60px; */
    text-align: center;
    justify-content: center;
}

.btn-request-compact:hover:not(:disabled) {
  background: #001a57;
  transform: translateY(-2px);
}

.btn-request-compact:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.btn-request-compact i {
  font-size: 16px;
}

.approved-info {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  padding: 8px;
  background: #ffffff;
  border-radius: 8px;
  border: 1px solid #e9ecef;
  text-align: center;
  color: #000000;
}
.dropdown-menu .approved-info{
  background: none;
  border:none;
      flex-direction: row;


}
.request-actions-grid .info-display {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-bottom: 0px !important;
}

.info-value {
  font-size: 11px;
  font-weight: 600;
  color: #0B0736;
}

.approval-badge {
  display: flex;
  align-items: center;
  gap: 4px;
  color: #28a745;
  font-size: 11px;
  font-weight: 600;
}

.pending-info {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 10px;
  background: #fff3cd;
  /* border-radius: 8px; */
  border: 1px solid #ffeaa7;
  gap: 5px;
}
.dropdown-menu .pending-info{
    background: none;
  border: none;
}
.pending-status {
  display: flex;
  align-items: center;
  gap: 4px;
  color: #856404;
  font-size: 11px;
}

.btn-cancel-small {
  background: #dc3545;
  color: white;
  border: none;
  border-radius: 4px;
  width: 20px;
  height: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  font-size: 10px;
}

.btn-view-small {
  background: var(--gradient-primary) !important;
  color: #ffffff !important;
  border: none;
  border-radius: 4px;
  width: 24px;
  height: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  font-size: 12px;
}

.cannot-request-info {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
  padding: 10px;
  background: #f8d7da;
  border-radius: 8px;
  border: 1px solid #f5c6cb;
  color: #721c24;
  font-size: 11px;
  text-align: center;
}

@media (max-width: 768px) {
  .request-actions-grid {
    grid-template-columns: 1fr;
    gap: 8px;
  }
  
  .btn-request-compact {
    min-height: 50px;
    padding: 10px 6px;
    font-size: 11px;
  }
}
.floor-plan-slider-image{
  max-height: 300px;
}
.lightbox-header-right{
  float: right;
}
.btn-success{
  background: var(--gradient-primary) !important;
  border-color: var(--color-primary);
}
.btn-success:hover,.btn-success:active,.btn-success:focus{
  background: var(--gradient-primary) !important;
  border-color: var(--color-primary) !important;
}
.btn-success svg{
      margin-bottom: 4px;

}
.card-main{
  background: none !important;
}
.property-actions .btn {
  font-weight: 500;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 14px;
  font-size: 13px;
  border-radius: 8px;
}

.btn-chat-agent-inline {
  color: #fff;
  background: #0d6efd;
  border: none;
  cursor: pointer;
}
.btn-chat-agent-inline:hover {
  background: #0b5ed7;
  color: #fff;
}
.btn-chat-agent-inline i {
  font-size: 15px;
}
.dropdown-item-btn{
  display: flex;
  gap: 10px;
}

/* viewing */
.viewing-details {
  background: #e8f4fd;
  border-left: 4px solid #2196f3;
  padding: 12px;
  border-radius: 6px;
  margin-top: 8px;
}

.viewing-details-item {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 4px;
  font-size: 12px;
}

.viewing-details-item i {
  color: #2196f3;
  width: 16px;
}

.request-time.viewing {
  display: block;
  font-size: 10px;
  color: #666;
  margin-top: 2px;
}

@media (max-width: 768px) {
  .modal-content {
    width: 95%;
    margin: 10px;
  }
  
  .time-slots-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}
.bg-primary{
    background: var(--gradient-primary) !important;
}

@media (max-width: 580px) {

.property-main-info.mb-16 .specs-grid-main .spec-main-item{
    padding: 10px !important;
}
}
.image-overlay-right{
    right:16px;
   left:auto;
}
.sold-out-modal-title{
    color:#fff !important;
}

/* Sold-out modal: fit the viewport — header fixed, body scrolls (seller step is tall). */
.modal-content.sold-out-modal-content {
  max-width: 560px;
  width: 92%;
  max-height: calc(100vh - 40px);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}
.sold-out-modal-content .sold-out-modal-header {
  flex-shrink: 0;
}
.sold-out-modal-content .sold-out-modal-body {
  flex: 1 1 auto;
  min-height: 0;
  overflow-y: auto;
}

@media (max-width: 768px) {
  .card.card-main.p-0.radius-12.overflow-hidden .property-content .spec-main-value {
    font-size: 15px !important;
  }
}

@media (max-width: 480px) {
  .card.card-main.p-0.radius-12.overflow-hidden .property-content .spec-main-value {
    font-size: 14px !important;
  }
}
@media (min-width: 991px) and (max-width: 1226px) {
    .info-value{
        font-size: 10px;
    }
    .approved-info{
        padding: 5px;
    }
}

@media (min-width: 1227px) and (max-width: 1303px) {
    .info-value{
        font-size: 11px;
    }
    .approved-info{
        padding: 6px;
    }
}
.additional-field span{
margin: 0 2px;
}
.modal-header h4{
    font-size:20px !important;
}
/* Rejection Alert Styles */
/* Rejection Alert Styles */
.rejection-alert-container {
  /*padding: 0 16px;*/
  margin-bottom: 16px;
}

.rejection-alert {
  background: #fff;
  border-left: 4px solid #dc3545;
  border-radius: 12px;
  padding: 16px 20px;
  margin-bottom: 0;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
  display:flex;
}

.rejection-alert-header {
  font-size: 16px;
  color: #dc3545;
  display: inline-flex;
  align-items: center;
  border-right: 2px solid #ffe0e0;
  padding-right: 16px;
  margin-right: 16px;
}

.rejection-alert-header i {
  font-size: 18px;
}

.rejection-alert-header strong {
  font-weight: 600;
}

.rejection-alert-body {
  display: inline-flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 20px;
}

.rejection-reason-wrapper {
  display: flex;
  align-items: baseline;
  gap: 8px;
  flex-wrap: wrap;
}

.rejection-reason-label {
  font-weight: 600;
  color: #721c24;
  margin: 0;
  font-size: 14px;
}

.rejection-reason-text {
  color: #721c24;
  font-size: 14px;
  margin: 0;
  font-weight: 500;
}

.rejection-meta {
  display: inline-flex;
  align-items: center;
}

.rejection-date {
  color: #6c757d;
  font-size: 13px;
  display: flex;
  align-items: center;
  gap: 4px;
}

.rejection-date i {
  font-size: 14px;
}

@media (max-width: 768px) {
  .rejection-alert {
    padding: 12px 16px;
  }
  
  .rejection-alert-header {
    display: flex;
    border-right: none;
    border-bottom: 1px solid #ffe0e0;
    padding-bottom: 8px;
    margin-bottom: 8px;
    padding-right: 0;
    margin-right: 0;
    width: 100%;
  }
  
  .rejection-alert-body {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 8px;
    width: 100%;
  }
  
  .rejection-reason-wrapper {
    flex-wrap: wrap;
  }
}

/* ── Floor Plans section grid (added in Property Details) ── */
.floor-plans-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 16px;
}

.floor-plan-card {
  background: #fff;
  border: 1px solid rgba(15, 23, 42, 0.08);
  border-radius: 12px;
  overflow: hidden;
  cursor: pointer;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
  display: flex;
  flex-direction: column;
}
.floor-plan-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 22px rgba(15, 23, 42, 0.12);
}
.floor-plan-card-thumb {
  position: relative;
  width: 100%;
  aspect-ratio: 4 / 3;
  background: #f1f5f9;
  overflow: hidden;
}
.floor-plan-card-thumb img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}
.floor-plan-card-placeholder {
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #94a3b8;
  font-size: 28px;
}
.floor-plan-card-overlay {
  position: absolute;
  inset: 0;
  background: rgba(11, 7, 54, 0);
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  font-size: 24px;
  opacity: 0;
  transition: background 0.2s ease, opacity 0.2s ease;
}
.floor-plan-card:hover .floor-plan-card-overlay {
  background: rgba(11, 7, 54, 0.45);
  opacity: 1;
}
.floor-plan-card-name {
  padding: 10px 12px;
  font-size: 0.85rem;
  font-weight: 600;
  color: #0B0736;
  border-top: 1px solid rgba(15, 23, 42, 0.06);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* Icon used next to each Additional Feature row label */
.feature-row-icon {
  color: #16a34a;
  font-size: 0.9rem;
}

/* Features section: the "Features" title runs left, and selected amenity
   pills wrap to fill the same line, dropping to extra rows as needed. */
.features-section-title {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
}
.features-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-left: 4px;
}
.feature-pill {
  display: inline-flex;
  align-items: center;
  background: #eef2ff;
  color: #1e3a8a;
  border: 1px solid #c7d2fe;
  border-radius: 999px;
  padding: 4px 12px;
  font-size: 0.75rem;
  font-weight: 500;
  line-height: 1;
  white-space: nowrap;
}
.feature-pill i {
  color: #16a34a;
  font-size: 0.8rem;
}
.info-item .full-width{
  flex-direction: column !important;
}
:deep(.flex-column){
  flex-direction: column !important;

}
.badge.feature{
      background-color: transparent !important;
    color: #0b0736;
      font-weight: bold !important;
    font-size: 12px !important;
    text-transform: capitalize !important;
}

/* Internal Updates — PropertyAgentUpdatesPanel.vue */

.ps-mobile-approved-viewings {
  padding: 0 16px;
  margin-top: 16px;
  margin-bottom: 0;
  width: 100%;
  box-sizing: border-box;
}

@media (min-width: 769px) {
  .ps-mobile-approved-viewings {
    display: none;
  }
}

.ps-mobile-agent-updates {
  padding: 0 16px;
  margin-top: 20px;
  margin-bottom: 8px;
  width: 100%;
  box-sizing: border-box;
}

@media (min-width: 769px) {
  .ps-mobile-agent-updates {
    display: none;
  }
}

</style>
<style>
/* Owner details modal must sit above app header/nav (style.css forces .modal-overlay to z-index 100). */
body .owner-details-modal-overlay {
  z-index: 105000 !important;
}

body .owner-details-modal-overlay .owner-card {
  z-index: 105001;
}

/* Property actions open — allow sidebar to grow, keep same width/position */
body.property-actions-open .sidebar-sticky-container {
  max-height: none !important;
  overflow: visible !important;
}

body.property-actions-open .agent-sidebar-card {
  height: auto !important;
  max-height: none !important;
  overflow: visible !important;
}

body.property-actions-open .property-actions-accordion__header {
  background: var(--gradient-primary) !important;
  color: #ffffff !important;
}

body.property-actions-open .property-actions-accordion__title,
body.property-actions-open .property-actions-accordion__chevron {
  color: #ffffff !important;
}

body.property-actions-open .sidebar-approved-viewings {
  margin-top: 12px;
}

.property-show-inner{
  padding: 0 !important;
  width: 100%;
  max-width: none;
}

.property-show-inner:not(.property-show-inner--mobile) {
  background: #fff;
}

@media (max-width: 768px) {
  .property-show-inner {
    padding: 0 !important;
    background: transparent;
  }
}
.flex-column{
  flex-direction: column !important;

}
/* History Timeline */
.history-timeline {
    position: relative;
    padding-left: 30px;
}

.history-timeline::before {
    content: '';
    position: absolute;
    left: 8px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #e9ecef;
}

.history-item {
    display: flex;
    gap: 16px;
    margin-bottom: 20px;
    position: relative;
}

.history-item-dot {
    flex-shrink: 0;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: #f8f9fa;
    border: 2px solid var(--color-primary);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #0B0736;
    font-size: 14px;
    margin-top: 2px;
    z-index: 1;
}

.history-item-content {
    flex: 1;
    background: #f8f9fa;
    padding: 12px 16px;
    border-radius: 8px;
    border: 1px solid #e9ecef;
}

.history-item-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 4px;
    margin-bottom: 4px;
}

.history-item-time {
    font-size: 12px;
    color: #6c757d;
}

.history-item-description {
    font-size: 14px;
    color: #333;
}

.history-item-changes {
    margin-top: 8px;
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
}

.history-item-changes .badge {
    background: #f1f3f5;
    color: #495057;
    font-weight: 400;
    font-size: 11px;
    padding: 4px 8px;
    border-radius: 4px;
}

.history-modal .modal-content {
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
    overflow: hidden;
}

.history-modal .modal-header {
    background: linear-gradient(180deg, #fff, #141e50c9 0%, #050a28f2);
    color: white;
}

.history-modal .modal-title {
    color: white !important;
}
</style>
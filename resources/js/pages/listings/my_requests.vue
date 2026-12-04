<template>
    <div class="dashboard-main-body requests-smart">
        <Breadcrumb title="My Requests" :breadcrumbs="[
            { name: 'My Requests' }
        ]" />
    
        <div class="card basic-data-table">
            <div class="card-body">
                <div class="table-toolbar d-flex flex-wrap align-items-center justify-content-between gap-3"
                    style="border-bottom: none; padding-bottom: 8px; padding-top: 1px;">
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <div class="d-flex align-items-center gap-2">
                            <select class="form-select form-select-lr w-auto rounded-3 me-10" v-model="selectedShow"
                                style="border-radius: 10px; height: 2.4rem;">
                                <option value="10">10</option>
                                <option value="15">15</option>
                                <option value="20">20</option>
                            </select>
                            <span>entries per page</span>
                        </div>
                    </div>
                       <div class="search-container">
                              <!--<button class="btn btn-warning" @click="openVacationModal">-->
                              <!--  <i class="ri-suitcase-line me-1"></i>-->
                              <!--  Vacation Mode-->
                              <!--</button>-->
                            <div class="icon-field d-flex align-items-center" style="padding-bottom: 5px;">
                                <span class="me-13">Search:</span>
                                <div class="position-relative" style="width: 100%; max-width: 300px;">
                                    <input 
                                        type="text" 
                                        class="form-control form-control-sm w-100 px-3 pe-5" 
                                        v-model="searchText"
                                        placeholder="Search by name, email, property, status..."
                                        style="border-radius: 10px; height: 2.5rem;" 
                                    />
                                    <i class="ri-search-line position-absolute end-0 top-50 translate-middle-y me-3" 
                                       style="color: #6c757d;"></i>
                                </div>
                            </div>
                        </div>
                </div>
                <!-- Filter Tabs -->
                <div ref="tabsTrack" class="filter-tabs req-tabs mb-4">
                    <span class="req-tab-ind" aria-hidden="true"></span>
                    <button 
                        v-for="tab in filterTabs" 
                        :key="tab.value"
                        class="tab-btn"
                        :class="{ active: activeFilter === tab.value }"
                        @click="activeFilter = tab.value"
                    >
                        <i class="req-tab-dot" :class="`is-${tab.value}`" aria-hidden="true"></i>
                        {{ tab.label }}
                        <span class="tab-count" v-if="getTabCount(tab.value) > 0" :key="getTabCount(tab.value)">
                            {{ getTabCount(tab.value) }}
                        </span>
                    </button>
                </div>
                <!-- Mobile: status bottom-sheet picker instead of the wrapping tabs -->
                <MobileStatusFilter v-model="activeFilter" :options="statusOptions" class="filter-mobile mb-3" />

                <div class="overflow-x-auto">
                    <!-- Rejected Listings tab: the user's listings rejected by an approver -->
                    <table v-if="isRejectedListingsTab" class="table bordered-table mb-0 mx-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Property</th>
                                <th>Rejection Reason</th>
                                <th>Rejected By</th>
                                <th>Rejected Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(listing, rowIndex) in rejectedListings" :key="`rejected-${listing.id}`" class="req-row" :style="{ '--row-i': rowIndex }">
                                <td data-label="" class="req-cell-ref"><span class="req-ref">#{{ listing.reference_number || listing.id }}<small>{{ timeAgo(listing.rejected_at) }}</small></span></td>
                                <td data-label="" class="req-cell-prop">
                                    <div class="req-prop">
                                        <span class="req-tile" :style="tileStyle(listing.area || listing.title)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M3 11 12 4l9 7v9H3z"/><path d="M10 20v-6h4v6"/></svg><img v-if="listing.main_image?.image_url || listing.main_image" :src="listing.main_image?.image_url || listing.main_image" class="req-tile__img" alt="" loading="lazy" @error="$event.target.style.display = 'none'" /></span>
                                        <div class="req-prop__text">
                                            <b>{{ listing.title || 'Untitled listing' }}</b>
                                            <div class="req-prop__meta">{{ listing.area }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Reason">
                                    <span class="rejection-reason-cell">{{ listing.rejection_reason }}</span>
                                </td>
                                <td data-label="Rejected by">{{ listing.rejected_by_name || '-' }}</td>
                                <td data-label="Rejected">{{ listing.rejected_at ? formatDate(listing.rejected_at) : '-' }}</td>
                                <td data-label="" class="req-cell-actions">
                                    <div class="d-flex gap-2 flex-wrap">
                                        <button type="button" class="btn btn-sm btn-outline-primary" @click="viewProperty(listing.id)">
                                            <i class="ri-home-line me-1"></i> View
                                        </button>
                                        <button type="button" class="btn btn-sm btn-primary" @click="editRejectedListing(listing)">
                                            <i class="ri-edit-line me-1"></i> Edit &amp; Resubmit
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <table v-else class="table bordered-table mb-0 mx-0">
                        <thead>
                            <tr>
                                <th @click="sortBy('reference_number')">#</th>
                                <th @click="sortBy('requester_name')">Requested From</th>
                                <th @click="sortBy('property_title')"  v-if="hasShowAllColumn">Requested To</th>
                                <th @click="sortBy('property_title')"  v-if="!hasShowAllColumn">Property</th>
                                <th @click="sortBy('request_type')">Request Type</th>
                                <th @click="sortBy('status')">Status</th>
                                <th @click="sortBy('created_at')">Requested Date</th>
                                <th @click="sortBy('responded_at')">Response Date</th>

                                <!-- <th @click="sortBy('converted_at')">Sold Out Info</th> -->
                                <th>Review</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(request, rowIndex) in paginatedRequests" :key="request.id" class="req-row" :style="{ '--row-i': rowIndex }">
                                <td data-label="" class="req-cell-ref"><span class="req-ref">#{{ request.reference_number }}<small>{{ timeAgo(request.created_at) }}</small></span></td>
                                <td data-label="Requested from">
                                    <PersonHoverCard
                                        :user-id="request.requested_by?.id"
                                        :name="request.requester_name"
                                        :avatar="request.requested_by?.avatar"
                                        @click="goToUser(request.requested_by?.id)"
                                    >
                                        <div class="d-flex align-items-center" style="cursor: pointer;">
                                            <span class="req-av me-12">
                                                <span class="req-ini req-ini--lg">{{ initials(request.requester_name) }}</span>
                                                <img v-if="request.requested_by?.avatar" :src="request.requested_by.avatar" alt="" @error="$event.target.style.display = 'none'" />
                                            </span>
                                            <div class="flex-grow-1">
                                                <span class="text-md mb-0 fw-bolder text-primary-light d-block">{{ request.requester_name }}</span>

                                            </div>
                                        </div>
                                    </PersonHoverCard>
                                </td>
                                <td v-if="hasShowAllColumn" data-label="" class="req-cell-prop">
                                    <div class="req-prop">
                                        <span class="req-tile" :style="tileStyle(request.property_title)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M3 11 12 4l9 7v9H3z"/><path d="M10 20v-6h4v6"/></svg><img v-if="request.listing?.image" :src="request.listing?.image" class="req-tile__img" alt="" loading="lazy" @error="$event.target.style.display = 'none'" /></span>
                                        <div class="req-prop__text">
                                            <b>{{ request.property_title }}</b>
                                            <div v-if="compactPrice(request.listing?.price) || sizeLabel(request.listing)" class="req-prop__meta">
                                                <em v-if="compactPrice(request.listing?.price)">{{ compactPrice(request.listing?.price) }}</em>
                                                <template v-if="sizeLabel(request.listing)"> · {{ sizeLabel(request.listing) }}</template>
                                            </div>
                                            <PersonHoverCard
                                                :user-id="request.listing?.agent_id"
                                                :name="request.listing?.agent"
                                                :avatar="request.listing?.agent_avatar"
                                                @click="goToUser(request.listing?.agent_id)"
                                            >
                                                <span class="req-to" style="cursor: pointer;">
                                                    <span class="req-to__arrow" aria-hidden="true"><i></i><i></i><i></i></span>
                                                    <span class="req-av req-av--sm">
                                                        <span class="req-ini">{{ initials(request.listing?.agent) }}</span>
                                                        <img v-if="request.listing?.agent_avatar" :src="request.listing.agent_avatar" alt="" @error="$event.target.style.display = 'none'" />
                                                    </span>
                                                    {{ request.listing.agent }}
                                                </span>
                                            </PersonHoverCard>
                                        </div>
                                    </div>
                                </td>
                                <td v-if="!hasShowAllColumn" data-label="" class="req-cell-prop">
                                    <div class="req-prop">
                                        <span class="req-tile" :style="tileStyle(request.property_title)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M3 11 12 4l9 7v9H3z"/><path d="M10 20v-6h4v6"/></svg><img v-if="request.listing?.image" :src="request.listing?.image" class="req-tile__img" alt="" loading="lazy" @error="$event.target.style.display = 'none'" /></span>
                                        <div class="req-prop__text">
                                            <b>{{ request.property_title }}</b>
                                            <div v-if="compactPrice(request.listing?.price) || sizeLabel(request.listing)" class="req-prop__meta">
                                                <em v-if="compactPrice(request.listing?.price)">{{ compactPrice(request.listing?.price) }}</em>
                                                <template v-if="sizeLabel(request.listing)"> · {{ sizeLabel(request.listing) }}</template>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                
                                <td data-label="Type">
                                    <div class="d-flex flex-column">
                                        <span class="req-type req-type--live mb-1 align-self-start" :class="`req-type--${request.request_type}`">
                                            <i :class="requestTypeIcon(request.request_type)" aria-hidden="true"></i>
                                            {{ getRequestTypeLabel(request.request_type) }}
                                        </span>
                                        
                                        <div v-if="request?.request_type=='viewing'" class="mt-1">
                                    <div class="req-view" :class="`is-${viewingInfo(request.full_datetime, request.formatted_date, request.formatted_time).state}`">
                                        <span class="req-view__cal" aria-hidden="true"><i class="req-view__rings"></i><b>{{ viewingInfo(request.full_datetime, request.formatted_date, request.formatted_time).mon }}</b><strong>{{ viewingInfo(request.full_datetime, request.formatted_date, request.formatted_time).day }}</strong><small>{{ viewingInfo(request.full_datetime, request.formatted_date, request.formatted_time).wd }}</small></span>
                                        <span class="req-view__text">
                                            <span class="req-view__time"><i class="ri-time-line" aria-hidden="true"></i>{{ viewingInfo(request.full_datetime, request.formatted_date, request.formatted_time).time }}</span>
                                            <em v-if="viewingInfo(request.full_datetime, request.formatted_date, request.formatted_time).rel">{{ viewingInfo(request.full_datetime, request.formatted_date, request.formatted_time).rel }}</em>
                                        </span>
                                            <button 
                                                v-if="request.permissions.can_approve"
                                                class="req-view__edit"
                                                @click="editViewingTime(request)"
                                                title="Edit Viewing Time"
                                                aria-label="Edit viewing time"
                                            >
                                                <i class="ri-edit-2-line" aria-hidden="true"></i>
                                            </button>
                                    </div>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Status">
                                    <span class="req-stamp-box d-inline-flex flex-column gap-1">
                                        <span class="req-stamp" :class="`req-stamp--${request.status}`">{{ 
                                            request.status === 'converted' ? 'Sold Out' : 
                                            (request.status === 'in_progress' ? 'In Progress' : request.status) 
                                        }}</span>
                                        <span v-if="request.status === 'cancelled'" class="req-reason" :title="request.cancellation_reason"> {{ request.cancellation_reason }}</span>
                                    </span>
                                     
                                </td>
                                <td data-label="Requested">
                                    <span class="text-sm mb-0 fw-normal text-secondary-light d-block">{{ formatDate(request.created_at) }}</span>
                                </td>
                                       <td data-label="Response">
                                    <span class="text-sm mb-0 fw-normal text-secondary-light d-block">
                                        <template v-if="request.responded_at">{{ formatDate(request.responded_at) }}</template>
                                        <span v-else class="req-wait" :class="`is-${waitingInfo(request.created_at).level}`"><i :class="waitingInfo(request.created_at).level === 'stale' ? 'ri-alarm-warning-line' : 'ri-time-line'" aria-hidden="true"></i>Pending · {{ waitingInfo(request.created_at).label }}</span>
                                    </span>
                                </td>
                                <!-- <td>
                                    <div v-if="request.status === 'converted'" class="converted-info">
                                        <div class="d-flex align-items-center mb-2">
                                            <i class="ri-checkbox-circle-fill text-success me-2"></i>
                                            <span class="text-sm fw-bold text-success">Sold Out</span>
                                        </div>
                                        <div class="converted-details">
                                            <span class="text-xs text-muted d-block">
                                                By: {{ request.converted_by || 'You' }}
                                            </span>
                                            <span class="text-xs text-muted d-block">
                                                {{ formatDate(request.converted_at) }}
                                            </span>
                                        </div>
                                        <div v-if="request.conversion_notes" class="mt-2 p-2 bg-light rounded">
                                            <span class="text-xs text-muted">Notes: {{ request.conversion_notes }}</span>
                                        </div>
                                    </div>
                                    <div v-else-if="request.status === 'approved'" class="text-center">
                                        <span class="text-sm text-warning">
                                            <i class="ri-time-line me-1"></i>
                                            Ready for Sold Out
                                        </span>
                                    </div>
                                    <div v-else class="text-center">
                                        <span class="text-sm text-muted">-</span>
                                    </div>
                                </td> -->
                                    <td data-label="Review">
                                        <div v-if="request.review">
                                            <div class="review-display">
                                                <div class="review-text mb-1">
                                                    "{{ request.review }}"
                                                </div>
                                                <small class="text-muted d-block">
                                                    By: {{ request.reviewed_by?.name || 'Requester' }}
                                                </small>
                                                <small class="text-muted d-block">
                                                    {{ formatDate(request.reviewed_at) }}
                                                </small>
                                            </div>
                                        </div>
                                        
                                        <div v-else-if="request.request_type === 'viewing' && request.status === 'approved'">
                                            <span class="text-muted small">
                                                <i class="ri-star-line me-1"></i>
                                                No review yet
                                            </span>
                                        </div>
                                        
                                        <div v-else>
                                            <span class="text-muted">-</span>
                                        </div>
                                    </td>
                                 <td data-label="" class="req-cell-actions">
                                    <div class="dropdown">
                                        <button class="req-actions-btn" 
                                                type="button" 
                                                data-bs-toggle="dropdown" 
                                                aria-expanded="false"
                                                aria-label="Actions">
                                            <i class="ri-more-2-fill" aria-hidden="true"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end req-actions-menu">
                                            <li v-if="request.permissions.can_in_progress && request.request_type=='viewing'">
                                                <a class="dropdown-item " href="javascript:void(0)" @click="inProgressRequest(request.id)">
                                                    <iconify-icon icon="mdi:progress-clock" class="me-2 text-success"></iconify-icon>
                                                    In Progress 
                                                </a>
                                            </li>
                                            <!-- Approve Action -->
                                            <li v-if="request.permissions.can_approve">
                                                <a class="dropdown-item " href="javascript:void(0)" @click="approveRequest(request.id)">
                                                    <iconify-icon icon="ri:check-line" class="me-2 text-success"></iconify-icon>
                                                    Approve 
                                                </a>
                                            </li>
                                            <li v-if="request.permissions.can_approve && request.request_type=='viewing'">
                                                <a class="dropdown-item" href="javascript:void(0)" @click="editViewingTime(request)">
                                                    <iconify-icon icon="ri:time-line" class="me-2 text-info"></iconify-icon>
                                                    Edit Viewing Time
                                                </a>
                                            </li>
                                            <!-- Reject Action -->
                                            <li v-if="request.permissions.can_reject">
                                                <a class="dropdown-item " href="javascript:void(0)" @click="rejectRequest(request.id)">
                                                    <iconify-icon icon="ri:close-line" class="me-2 text-danger"></iconify-icon>
                                                    Reject 
                                                </a>
                                            </li>
                                            
                                            <!-- Mark as Sold Out -->
                                            <li v-if="request.permissions.can_convert">
                                                <a class="dropdown-item " href="javascript:void(0)" @click="markAsConverted(request)">
                                                    <iconify-icon icon="ri:checkbox-circle-line" class="me-2 text-primary"></iconify-icon>
                                                    Sold Out
                                                </a>
                                            </li>
                                            
                                            <!-- Sold Out Status Display -->
                                            <li v-if="request.status === 'converted'" class="dropdown-item disabled">
                                                <span class="">
                                                    <iconify-icon icon="ri:checkbox-circle-fill" class="me-2 text-success"></iconify-icon>
                                                    Sold Out
                                                </span>
                                                <br>
                                                <span class="text-muted small">
                                                    {{ formatDate(request.converted_at) }}
                                                </span>
                                            </li>
                                            
                                            <!-- View Property -->
                                            <li >
                                                <a class="dropdown-item " href="javascript:void(0)" 
                                                   @click="viewProperty(request.listing.id)">
                                                    <iconify-icon icon="ri:home-line" class="me-2 text-primary"></iconify-icon>
                                                    View Property
                                                </a>
                                            </li>
                                            
                                            <!-- Cancel Request -->
                                            <li v-if="request.permissions.can_cancel">
                                                <a class="dropdown-item " href="javascript:void(0)" @click="cancelRequest(request.listing?.id, request.request_type)">
                                                    <iconify-icon icon="ri:close-circle-line" class="me-2 text-warning"></iconify-icon>
                                                    Cancel Request
                                                </a>
                                            </li>
                                            
                                            <!-- No Actions Available -->
                                            <li v-if="!hasAvailableActions(request)">
                                                <span class="dropdown-item text-muted">No actions available</span>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- Empty State -->
                    <div v-if="!loading && filteredRequests.length === 0" class="text-center py-5">
                        <svg class="req-empty-art" viewBox="0 0 110 90" aria-hidden="true">
                            <ellipse cx="55" cy="84" rx="34" ry="4" fill="#efe8f4" />
                            <path d="M18 46 30 18h50l12 28v26a6 6 0 0 1-6 6H24a6 6 0 0 1-6-6z" fill="#f4eef8" stroke="var(--color-primary, #733e87)" stroke-width="3" stroke-linejoin="round" />
                            <path d="M18 46h22l5 9h20l5-9h22" fill="none" stroke="var(--color-primary, #733e87)" stroke-width="3" stroke-linejoin="round" />
                            <path class="req-empty-spark" d="M92 10l1.6 4 4 1.6-4 1.6-1.6 4-1.6-4-4-1.6 4-1.6z" fill="#d4a72c" />
                            <path class="req-empty-spark" style="animation-delay:.8s" d="M14 22l1.2 3 3 1.2-3 1.2-1.2 3-1.2-3-3-1.2 3-1.2z" fill="#d4a72c" />
                        </svg>
                        <h5 class="mt-3">{{ isRejectedListingsTab ? 'No Rejected Listings' : 'No Requests Found' }}</h5>
                        <p class="text-muted">{{ isRejectedListingsTab ? 'None of your listings have been rejected.' : "You don't have any incoming access requests yet." }}</p>
                    </div>

                    <!-- Loading State -->
                    <div v-if="loading" role="status">
                        <span class="visually-hidden">Loading requests...</span>
                        <div class="req-skeleton" aria-hidden="true">
                            <div v-for="n in 6" :key="n" class="req-skeleton__row">
                                <span class="req-bone req-bone--avatar"></span>
                                <span class="req-bone" :style="{ width: (22 + (n % 3) * 6) + '%' }"></span>
                                <span class="req-bone req-bone--chip"></span>
                                <span class="req-bone" style="width: 14%"></span>
                                <span class="req-bone req-bone--chip"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Pagination -->
                    <div class="requests-pagination d-flex flex-wrap align-items-center justify-content-between gap-2 mt-24" v-if="!loading && filteredRequests.length > 0">
                        <span>
                            Showing {{ paginationMeta.total ? startIndex + 1 : 0 }} to {{ endIndex }} of {{ paginationMeta.total }} entries
                        </span>
                        <ul class="pagination d-flex flex-wrap align-items-center gap-2 justify-content-center">
                            <li class="page-item">
                                <a class="page-link text-secondary-light fw-medium radius-4 border-0 px-10 py-10 d-flex align-items-center justify-content-center h-32-px w-32-px bg-base"
                                    href="javascript:void(0)" @click="goToPage(currentPage - 1)"
                                    :class="{ disabled: currentPage === 1 }">
                                    <iconify-icon icon="ep:d-arrow-left" class="text-xl"></iconify-icon>
                                </a>
                            </li>
                            <li class="page-item">
                                <a class="page-link text-secondary-light fw-medium radius-4 border-0 px-10 py-10 d-flex align-items-center justify-content-center h-32-px w-32-px bg-base"
                                    href="javascript:void(0)" @click="goToPage(currentPage - 1)"
                                    :class="{ disabled: currentPage === 1 }">
                                    <iconify-icon icon="ep:arrow-left"></iconify-icon>
                                </a>
                            </li>

                            <li v-for="(page, i) in visiblePages" :key="`p-${i}-${page}`" class="page-item">
                                <span v-if="page === '…'" class="page-gap">…</span>
                                <a v-else href="javascript:void(0)"
                                    class="page-link fw-medium radius-4 border-0 px-10 py-10 d-flex align-items-center justify-content-center h-32-px w-32-px"
                                    :class="{
                                        'bg-primary-600 text-white': currentPage === page,
                                        'bg-primary-50 text-secondary-light': currentPage !== page
                                    }" @click="goToPage(page)">
                                    {{ page }}
                                </a>
                            </li>

                            <li class="page-item">
                                <a class="page-link text-secondary-light fw-medium radius-4 border-0 px-10 py-10 d-flex align-items-center justify-content-center h-32-px w-32-px bg-base"
                                    href="javascript:void(0)" @click="goToPage(currentPage + 1)"
                                    :class="{ disabled: currentPage === totalPages }">
                                    <iconify-icon icon="ep:arrow-right" class="text-xl"></iconify-icon>
                                </a>
                            </li>

                            <li class="page-item">
                                <a class="page-link text-secondary-light fw-medium radius-4 border-0 px-10 py-10 d-flex align-items-center justify-content-center h-32-px w-32-px bg-base"
                                    href="javascript:void(0)" @click="goToPage(currentPage + 1)"
                                    :class="{ disabled: currentPage === totalPages }">
                                    <iconify-icon icon="ep:d-arrow-right" class="text-xl"></iconify-icon>
                                </a>
                            </li>
                                
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Response Modal -->
        <div v-if="showResponseModal" class="modal-overlay" @click="showResponseModal = false">
            <div class="modal-content req-modal" :class="currentResponseType === 'rejected' ? 'req-modal--reject' : 'req-modal--approve'" @click.stop style="max-width: 500px;">
                <div class="modal-header">
                    <span class="req-modal__badge" aria-hidden="true"><i :class="currentResponseType === 'rejected' ? 'ri-close-line' : 'ri-check-line'"></i></span>
                    <h5 class="modal-title">Respond to Request</h5>
                    <button type="button" class="btn-close" @click="showResponseModal = false"></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">Response Notes <span v-if="currentResponseType === 'rejected'" class="text-danger">*</span></label>
                        <textarea 
                            v-model="responseNotes" 
                            class="form-control" 
                            rows="4" 
                            placeholder="Add any notes for the requester..."
                            :class="{ 'is-invalid': currentResponseType === 'rejected' && !responseNotes.trim() }"
                        ></textarea>
                        <div v-if="currentResponseType === 'rejected' && !responseNotes.trim()" class="invalid-feedback">
                            Please provide a reason for rejection
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" @click="showResponseModal = false">Cancel</button>
                    <button type="button" class="btn btn-primary" @click="confirmResponse" :disabled="currentResponseType === 'rejected' && !responseNotes.trim()">
                        Confirm 
                    </button>
                </div>
            </div>
        </div>

        <!-- Convert Modal -->
        <div v-if="showConvertModal" class="modal-overlay" @click="showConvertModal = false">
            <div class="modal-content req-modal req-modal--sold" @click.stop style="max-width: 500px;">
                <div class="modal-header">
                    <span class="req-modal__badge" aria-hidden="true"><i class="ri-checkbox-circle-line"></i></span>
                    <h5 class="modal-title">Mark as Sold Out</h5>
                    <button type="button" class="btn-close" @click="showConvertModal = false"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="ri-information-line me-2"></i>
                        You are marking this request as Sold Out. This indicates the lead has been successfully processed.
                    </div>
                    <div class="form-group">
                        <label class="form-label">Sold Out Notes (Optional)</label>
                        <textarea 
                            v-model="conversionNotes" 
                            class="form-control" 
                            rows="4" 
                            placeholder="Add any notes about the conversion outcome..."
                        ></textarea>
                        <small class="text-muted">Example: Lead successfully Sold Out, deal closed, meeting scheduled, etc.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" @click="showConvertModal = false">Cancel</button>
                    <button type="button" class="btn btn-success" @click="confirmConvert">
                        <i class="ri-check-line me-2"></i>
                        Mark as Sold Out
                    </button>
                </div>
            </div>
        </div>
    </div>
    <!-- Time Edit Modal -->
<div v-if="showTimeEditModal" class="modal-overlay" @click="showTimeEditModal = false">
    <div class="modal-content req-modal req-modal--time" @click.stop style="max-width: 500px;">
        <div class="modal-header">
            <span class="req-modal__badge" aria-hidden="true"><i class="ri-time-line"></i></span>
            <h5 class="modal-title">Edit Viewing Time</h5>
            <button type="button" class="btn-close" @click="showTimeEditModal = false"></button>
        </div>
        <div class="modal-body">
            <div class="alert alert-info">
                <i class="ri-information-line me-2"></i>
                Update the viewing appointment details
            </div>
            
            <ViewingSlotPicker
                v-model:date="timeEditData.date"
                v-model:time="timeEditData.time"
                :min="new Date().toISOString().split('T')[0]"
                allow-custom-time
            />
            
           
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" @click="showTimeEditModal = false">
                Cancel
            </button>
            <button type="button" class="btn btn-primary" @click="saveTimeEdit">
                <i class="ri-save-line me-2"></i>
                Save Changes
            </button>
        </div>
    </div>
</div>
    <!-- Vacation Mode Modal -->
 <div v-if="showVacationModal" class="modal-overlay" @click="showVacationModal=false">
  <div class="modal-content req-modal req-modal--info" @click.stop style="max-width:500px">
    <div class="modal-header">
      <span class="req-modal__badge" aria-hidden="true"><i class="ri-suitcase-line"></i></span>
      <h5 class="modal-title">Vacation Mode</h5>
      <button type="button" class="btn-close" @click="showVacationModal=false"></button>
    </div>
    <div class="modal-body">
        <div class="form-group">
          <label>Activate Vacation Mode</label>
          <select class="form-select" v-model="vacationData.delegate_id" :disabled="!vacationData.active">
            <option value="">Select Agent to handle requests</option>
            <option v-for="agent in agentsList" :key="agent.id" :value="agent.id">
              {{ agent.name }}
            </option>
          </select>
        </div>
        
        <div class="form-check mt-3">
          <input type="checkbox" class="form-check-input" v-model="vacationData.active" id="vacationActive">
          <label class="form-check-label" for="vacationActive">Activate Vacation Mode</label>
        </div>

    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" @click="showVacationModal=false">Cancel</button>
      <button class="btn btn-warning" @click="saveVacationMode">Save</button>
    </div>
  </div>
</div>

<ProfilePopup
    v-if="showProfilePopup && profileUserId"
    v-model="showProfilePopup"
    :user-id="profileUserId"
    @update:model-value="closeProfilePopup"
/>

</template>
<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import Swal from 'sweetalert2'
import api from '@/plugins/axios'
import { useRouter } from 'vue-router'
import { openPropertyDetails } from '@/composables/usePropertyDetailsModal'
import PersonHoverCard from '@/components/shared/PersonHoverCard.vue'
import ProfilePopup from '@/components/kanban/shared/ProfilePopup.vue'
import MobileStatusFilter from '@/components/shared/MobileStatusFilter.vue'
import { pageWindow } from '@/utils/pageWindow'
import { useSlidingTabs } from '@/composables/useSlidingTabs'
import ViewingSlotPicker from '@/components/shared/ViewingSlotPicker.vue'
import { compactPrice, initials, requestTypeIcon, sizeLabel, tileStyle, timeAgo, viewingInfo, waitingInfo } from '@/utils/requestsUi'
import '../../../css/requests-smart.css'

const defaultAvatar = 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png'
const filtericon= '/assets/images/filter.png'
const router = useRouter()

// Data
const requests = ref([])
const loading = ref(true)
const selectedShow = ref(10)
const currentPage = ref(1)
const searchText = ref('') 
const sortedBy = ref('')
const sortAsc = ref(true)
const showResponseModal = ref(false)
const currentRequestId = ref(null)
const currentResponseType = ref('')
const responseNotes = ref('')
const activeFilter = ref('all')
const tabsTrack = ref(null)
useSlidingTabs(tabsTrack, () => activeFilter.value)
const showConvertModal = ref(false)
const conversionNotes = ref('')
const currentConvertingRequest = ref(null)
const showVacationModal = ref(false)
const paginationMeta = ref({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
    from: null,
    to: null,
})
const statusCounts = ref({
    all: 0,
    pending: 0,
    approved: 0,
    converted: 0,
    rejected: 0,
    cancelled: 0,
    in_progress: 0,
})
const showAllColumnMeta = ref(false)
let searchDebounceTimer = null

// Vacation Mode Data
const vacationData = ref({
    active: false,
    delegate_id: ''
})
const agentsList = ref([]) // Load from API
const hasShowAllColumn = computed(() => {
    if (showAllColumnMeta.value) return true
    return requests.value.some(request => request.show_all_column === true)
})
const hasAvailableActions = (request) => {
    return request.permissions.can_approve || 
           request.permissions.can_reject || 
           request.permissions.can_convert || 
           request.permissions.can_cancel;
}
const showTimeEditModal = ref(false)
const timeEditData = ref({
    id: null,
    date: '',
    time: '',
})

function editViewingTime(request) {
    timeEditData.value = {
        id: request.id,
        date: request.viewing_date || '',
        time: request.viewing_time || '',
    }
    showTimeEditModal.value = true
}
async function cancelRequest(id, requestType) {
    const result = await Swal.fire({
        title: 'Are you sure?',
        text: "Do you really want to cancel this request?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: 'var(--color-primary)',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, cancel it',
        cancelButtonText: 'No'
    })

    if (!result.isConfirmed) return

    try {
        const response = await api.post(`/listings/access-requests/${id}/cancel`, {
            request_type: requestType
        })

        if (response.data.status) {
            Swal.fire({
                title: 'Success!',
                text: 'Request cancelled successfully',
                icon: 'success',
                confirmButtonColor: 'var(--color-primary)'
            })

            await fetchMyRequests()
        } else {
            throw new Error(response.data.message)
        }

    } catch (err) {
        Swal.fire({
            title: 'Error!',
            text: err.response?.data?.message || 'Failed to cancel request',
            icon: 'error',
            confirmButtonColor: 'var(--color-primary)'
        })
    }
}
async function saveTimeEdit() {
    try {
        if (!timeEditData.value.date && !timeEditData.value.time) {
             showTimeEditModal.value = false
            Swal.fire('Error!', 'Please select both date or time', 'error')
            return
        }

        const response = await api.put(
            `/listings/access-requests/${timeEditData.value.id}/update-time`,
            {
                viewing_date: timeEditData.value.date,
                viewing_time: timeEditData.value.time,
                viewing_notes: timeEditData.value.notes
            }
        )

        if (response.data.status) {
             showTimeEditModal.value = false
            Swal.fire({
                title: 'Success!',
                text: 'Viewing time updated successfully',
                icon: 'success',
                confirmButtonColor: 'var(--color-primary)'
            })
           
            await fetchMyRequests()
        } else {
            throw new Error(response.data.message || 'Failed to update time')
        }
    } catch (err) {
        console.error('Error updating viewing time:', err)
         showTimeEditModal.value = false
        Swal.fire({
            title: 'Error!',
            text: 'Failed to update viewing time',
            icon: 'error',
            confirmButtonColor: 'var(--color-primary)'
        })
    }
}
const filterTabs = [
    { label: 'All', value: 'all' },
    { label: 'Pending', value: 'pending' },
    { label: 'Approved', value: 'approved' },
    { label: 'Sold Out', value: 'converted' },
    { label: 'Rejected', value: 'rejected' },
    { label: 'Cancelled', value: 'cancelled' },
    // Not an access-request status: the user's own listings rejected by an approver.
    { label: 'Rejected Listings', value: 'rejected_listings' }
]

const REJECTED_LISTINGS_TAB = 'rejected_listings'
const isRejectedListingsTab = computed(() => activeFilter.value === REJECTED_LISTINGS_TAB)
const rejectedListings = ref([])

// Server already applies status/search/sort/page — rows are the current page.
const filteredRequests = computed(() => (isRejectedListingsTab.value ? rejectedListings.value : requests.value))
const paginatedRequests = computed(() => requests.value)

const totalPages = computed(() =>
    Math.max(1, paginationMeta.value.last_page || 1)
)

// Compact page list (first, last, current ±1 with gaps) so it fits on mobile.
const visiblePages = computed(() => pageWindow(currentPage.value, totalPages.value))

const startIndex = computed(() => {
    if (!paginationMeta.value.total) return 0
    return (paginationMeta.value.from ? paginationMeta.value.from - 1 : 0)
})
const endIndex = computed(() =>
    paginationMeta.value.to || 0
)

const getTabCount = (status) => {
    if (status === 'all') return statusCounts.value.all || 0
    return statusCounts.value[status] || 0
}

const statusOptions = computed(() =>
    filterTabs.map((tab) => ({ ...tab, count: getTabCount(tab.value) }))
)

// Methods
function sortBy(key) {
    if (sortedBy.value === key) {
        sortAsc.value = !sortAsc.value
    } else {
        sortedBy.value = key
        sortAsc.value = true
    }
    currentPage.value = 1
    fetchMyRequests()
}

function goToPage(page) {
    if (page < 1 || page > totalPages.value) return
    if (page === currentPage.value) return
    currentPage.value = page
    fetchMyRequests()
}

function statusClass(status) {
    switch (status) {
        case 'approved':
            return 'bg-success-50 text-success-700 border border-success-200'
        case 'rejected':
            return 'bg-danger-50 text-danger-700 border border-danger-200'
        case 'pending':
            return 'bg-warning-50 text-warning-700 border border-warning-200'
        case 'cancelled':
            return 'bg-secondary-50 text-secondary-700 border border-secondary-200'
        case 'converted':
            return 'bg-success-50 text-success-700 border border-success-200'
        default:
            return 'bg-gray-50 text-gray-700 border border-gray-200'
    }
}

function requestTypeClass(type) {
    switch (type) {
        case 'unit_number':
            return 'bg-info-50 text-info-700 border border-info-200'
        case 'owner_data':
            return 'bg-purple-50 text-purple-700 border border-purple-200'
        default:
            return 'bg-gray-50 text-gray-700 border border-gray-200'
    }
}
function truncateText(text, maxLength) {
    if (!text) return ''
    if (text.length <= maxLength) return text
    return text.substring(0, maxLength) + '...'
}

function getRequestTypeLabel(type) {
    const types = {
        'unit_number': 'Unit Number',
        'owner_data': 'Owner Information'
    }
    return types[type] || type
}

function formatDate(dateString) {
    if (!dateString) return 'N/A'
    const date = new Date(dateString)
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    })
}
const showProfilePopup = ref(false)
const profileUserId = ref(null)
function goToUser(userId) {
    if (userId) {
        profileUserId.value = userId
        showProfilePopup.value = true
    }
}
function closeProfilePopup() {
    showProfilePopup.value = false
    profileUserId.value = null
}
function viewProperty(propertyId) {
    if (propertyId) {
        openPropertyDetails(propertyId)
    } else {
        Swal.fire({
            title: 'Error!',
            text: 'Property not found',
            icon: 'error',
            confirmButtonColor: 'var(--color-primary)'
        })
    }
}
watch(searchText, () => {
    if (searchDebounceTimer) clearTimeout(searchDebounceTimer)
    searchDebounceTimer = setTimeout(() => {
        currentPage.value = 1
        fetchMyRequests()
    }, 300)
})

watch(activeFilter, () => {
    currentPage.value = 1
    fetchMyRequests()
})

watch(selectedShow, () => {
    currentPage.value = 1
    fetchMyRequests()
})

/** "Rejected Listings" tab: the user's listings rejected by an approver (fix & resubmit). */
async function fetchRejectedListings() {
    try {
        loading.value = true
        const perPage = Number(selectedShow.value) || 10
        const params = { my_listings: 1, rejected: 1, page: currentPage.value, per_page: perPage }
        const refNo = searchText.value?.trim()
        if (refNo) params.reference_number = refNo
        const response = await api.get('/listings/properties', { params })
        const rows = Array.isArray(response.data?.data) ? response.data.data : []
        const meta = response.data?.meta || {}
        rejectedListings.value = rows
        const page = meta.current_page || currentPage.value
        const per = meta.per_page || perPage
        const total = meta.total ?? rows.length
        paginationMeta.value = {
            current_page: page,
            last_page: meta.last_page || 1,
            per_page: per,
            total,
            from: total ? (page - 1) * per + 1 : null,
            to: total ? (page - 1) * per + rows.length : null,
        }
        currentPage.value = page
        statusCounts.value = { ...statusCounts.value, [REJECTED_LISTINGS_TAB]: total }
    } catch (err) {
        console.error('Error fetching rejected listings:', err)
        rejectedListings.value = []
        Swal.fire({ title: 'Error!', text: 'Failed to load rejected listings', icon: 'error', confirmButtonColor: 'var(--color-primary)' })
    } finally {
        loading.value = false
    }
}

/** Badge count for the "Rejected Listings" tab while another tab is open. */
async function fetchRejectedListingsCount() {
    try {
        const response = await api.get('/listings/properties', { params: { my_listings: 1, rejected: 1, per_page: 1 } })
        const total = response.data?.meta?.total ?? (response.data?.data || []).length
        statusCounts.value = { ...statusCounts.value, [REJECTED_LISTINGS_TAB]: total }
    } catch (e) {
        // count is cosmetic
    }
}

function editRejectedListing(listing) {
    router.push(`/properties/${listing.id}/edit`)
}

async function fetchMyRequests() {
    if (isRejectedListingsTab.value) {
        return fetchRejectedListings()
    }
    try {
        loading.value = true
        const params = {
            page: currentPage.value,
            per_page: Number(selectedShow.value) || 10,
            status: activeFilter.value || 'all',
            search: searchText.value?.trim() || '',
        }
        if (sortedBy.value) {
            params.sort_by = sortedBy.value
            params.sort_dir = sortAsc.value ? 'asc' : 'desc'
        }

        const response = await api.get('/listings/access-requests/my-requests', { params })
        
        if (response.data.status) {
            const meta = response.data.meta || {}
            requests.value = (response.data.data || []).map(request => ({
                ...request,
                requester_name: request.requested_by?.name || 'Unknown',
                requester_email: request.requested_by?.email || 'Unknown',
                property_title: request.listing?.title || 'Unknown Property',
                converted_by_name: request.converted_by?.name || null
            }))
            paginationMeta.value = {
                current_page: meta.current_page || currentPage.value,
                last_page: meta.last_page || 1,
                per_page: meta.per_page || Number(selectedShow.value) || 10,
                total: meta.total ?? requests.value.length,
                from: meta.from ?? null,
                to: meta.to ?? null,
            }
            currentPage.value = paginationMeta.value.current_page
            if (meta.status_counts) {
                statusCounts.value = { ...statusCounts.value, ...meta.status_counts }
            }
            showAllColumnMeta.value = !!meta.show_all_column
            console.log('✅ MyRequests loaded:', requests.value.length, 'requests (page)', 'total=', paginationMeta.value.total)
        } else {
            throw new Error(response.data.message || 'Failed to fetch requests')
        }
    } catch (err) {
        console.error('Error fetching requests:', err)
        Swal.fire({
            title: 'Error!',
            text: 'Failed to load requests',
            icon: 'error',
            confirmButtonColor: 'var(--color-primary)'
        })
    } finally {
        loading.value = false
    }
}

async function refreshRequests() {
    await fetchMyRequests()
    Swal.fire({
        title: 'Refreshed!',
        text: 'Requests list updated',
        icon: 'success',
        timer: 1500,
        showConfirmButton: false
    })
}

function approveRequest(requestId) {
    currentRequestId.value = requestId
    currentResponseType.value = 'approved'
    responseNotes.value = ''
    showResponseModal.value = true
}
function inProgressRequest(requestId){
    currentRequestId.value = requestId
    currentResponseType.value = 'in_progress'
    responseNotes.value = ''
    showResponseModal.value = true
}
function rejectRequest(requestId) {
    currentRequestId.value = requestId
    currentResponseType.value = 'rejected'
    responseNotes.value = ''
    showResponseModal.value = true
}

async function confirmResponse() {
    if (currentResponseType.value === 'rejected' && !responseNotes.value.trim()) {
        return
    }

    try {
        const response = await api.put(
            `/listings/access-requests/${currentRequestId.value}/respond`,
            null,
            {
                params: {
                    status: currentResponseType.value,
                    response: responseNotes.value
                }
            }
        )

        if (response.data.status) {
            Swal.fire({
                title: 'Success!',
                text: `Request ${currentResponseType.value} successfully`,
                icon: 'success',
                confirmButtonColor: 'var(--color-primary)'
            })
            showResponseModal.value = false
            await fetchMyRequests()
        } else {
            throw new Error(response.data.message || 'Failed to respond to request')
        }
    }
    catch (err) {
        console.error('Error responding to request:', err)
        showResponseModal.value = false
        await fetchMyRequests()
    
        // اقرأ رسالة السيرفر من Axios
        let errorMessage = 'Failed to respond to request'
    
        if (err.response && err.response.data) {
            errorMessage = err.response.data.message || errorMessage
        }
    
        Swal.fire({
            title: 'Error!',
            text: errorMessage,
            icon: 'error',
            confirmButtonColor: 'var(--color-primary)'
        })
    }
}

function markAsConverted(request) {
    currentConvertingRequest.value = request
    conversionNotes.value = ''
    showConvertModal.value = true
}

async function confirmConvert() {
    try {
        const response = await api.put(
            `/listings/access-requests/${currentConvertingRequest.value.id}/convert`,
            {
                conversion_notes: conversionNotes.value
            }
        )

        if (response.data.status) {
            Swal.fire({
                title: 'Success!',
                text: 'Request marked as Sold Out successfully',
                icon: 'success',
                confirmButtonColor: 'var(--color-primary)'
            })
            showConvertModal.value = false
            await fetchMyRequests()
        } else {
            throw new Error(response.data.message || 'Failed to mark as Sold Out')
        }
    } catch (err) {
        console.error('Error converting request:', err)
        Swal.fire({
            title: 'Error!',
            text: 'Failed to mark as Sold Out',
            icon: 'error',
            confirmButtonColor: 'var(--color-primary)'
        })
    }
}

// Real-time Updates Methods
const echoListeners = ref([])
const pollingInterval = ref(null)

const initializeRealTimeUpdates = () => {
    const user = JSON.parse(localStorage.getItem('user'))
    if (!user || !window.Echo) {
        console.log('❌ Real-time updates not available, using polling...')
        startPolling()
        return
    }

    console.log('🔔 MyRequests: Initializing real-time updates for user:', user.id)

    try {
        const listener = window.Echo.private(`user.${user.id}`)
            .listen('.access.request.updated', (event) => {
                console.log('🎉 MyRequests: Real-time update received:', event)
                handleRealTimeUpdate(event)
            })
            .error((error) => {
                console.error('❌ Echo error:', error)
                startPolling()
            })

        echoListeners.value.push(listener)
    } catch (error) {
        console.error('❌ Failed to initialize Echo:', error)
        startPolling()
    }
}

const handleRealTimeUpdate = (event) => {
    if (event.action_type === 'requested') {
        console.log('🆕 New request received via real-time')
        fetchMyRequests()
        showNewRequestNotification(event)
    }
    
    if (event.action_type === 'cancelled') {
        console.log('❌ Request cancelled via real-time')
        fetchMyRequests()
        showCancelledNotification(event)
    }

    if (event.action_type === 'converted') {
        console.log('✅ Request Sold Out via real-time')
        fetchMyRequests()
        showConvertedNotification(event)
    }
}

const startPolling = () => {
    console.log('🔄 MyRequests: Starting polling every 10 seconds')
    pollingInterval.value = setInterval(async () => {
        await fetchMyRequests()
    }, 10000)
}

const showNewRequestNotification = (event) => {
    Swal.fire({
        title: 'New Request!',
        text: `New ${event.request_type} request received`,
        icon: 'info',
        timer: 3000,
        showConfirmButton: false,
        toast: true,
        position: 'top-end'
    })
}

const showCancelledNotification = (event) => {
    Swal.fire({
        title: 'Request Cancelled',
        text: `A ${event.request_type} request was cancelled`,
        icon: 'warning',
        timer: 3000,
        showConfirmButton: false,
        toast: true,
        position: 'top-end'
    })
}

const showConvertedNotification = (event) => {
    Swal.fire({
        title: 'Request Converted!',
        text: `A ${event.request_type} request was marked as Sold Out`,
        icon: 'success',
        timer: 3000,
        showConfirmButton: false,
        toast: true,
        position: 'top-end'
    })
}

const getCurrentUserId = () => {
    const user = JSON.parse(localStorage.getItem('user'))
    return user?.id
}

const cleanup = () => {
    echoListeners.value.forEach(listener => {
        if (listener && typeof listener.stopListening === 'function') {
            listener.stopListening('.access.request.updated')
        }
    })
    echoListeners.value = []

    if (pollingInterval.value) {
        clearInterval(pollingInterval.value)
        pollingInterval.value = null
    }
}
async function fetchAgents(){
  try{
    const res = await api.get('/listings/agents/?role=sales')
    if(res.data.status) agentsList.value=res.data.data
  }catch(e){ console.error(e) }
}

async function saveVacationMode(){
  try{
    const res = await api.post('/listings/agent/vacation', vacationData.value)
    if(res.data.status){
      Swal.fire('Success','Vacation mode saved!','success')
      showVacationModal.value=false
    }
  }catch(e){ Swal.fire('Error','Failed to save vacation mode','error') }
}
async function fetchVacationMode() {
    try {
        const { data } = await api.get('/listings/agent/vacation-mode')
        console.log(data);
        vacationData.value.active = data.data.on_vacation
        vacationData.value.delegate_id = data.data.delegate_agent_id || '' 
        console.log('Vacation Data Loaded:', vacationData.value)
    } catch (e) {
        console.error('Failed to fetch vacation mode:', e)
    }
}

function openVacationModal() {
    showVacationModal.value = true
    fetchVacationMode() 
}


// Lifecycle
onMounted(() => {
    fetchMyRequests(),
    fetchRejectedListingsCount(),
    fetchAgents(),
    setTimeout(() => {
        initializeRealTimeUpdates()
    }, 1000)
})

onUnmounted(() => {
    if (searchDebounceTimer) clearTimeout(searchDebounceTimer)
    cleanup()
})
</script>

<style scoped>
/* Pulse dot for pending requests */
.pulse-dot {
    display: inline-block;
    width: 8px;
    height: 8px;
    background: #f59e0b;
    border-radius: 50%;
    margin-left: 6px;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% {
        transform: scale(0.95);
        box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.7);
    }
    
    70% {
        transform: scale(1);
        box-shadow: 0 0 0 6px rgba(245, 158, 11, 0);
    }
    
    100% {
        transform: scale(0.95);
        box-shadow: 0 0 0 0 rgba(245, 158, 11, 0);
    }
}

/* Stats Cards */
.stat-card {
    background: white;
    border-radius: 8px;
    padding: 16px;
    text-align: center;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    border: 2px solid #e9ecef;
    cursor: pointer;
    transition: all 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

.stat-card.active {
    border-color: var(--color-primary);
    background: #f8f9ff;
}

.stat-number {
    font-size: 24px;
    font-weight: 700;
    color: #0B0736;
}

.stat-label {
    font-size: 12px;
    color: #6c757d;
    margin-top: 4px;
    font-weight: 600;
}

/* Filter Tabs */
.filter-tabs {
    display: flex;
    gap: 8px;
    border-bottom: 1px solid #e9ecef;
    padding-bottom: 16px;
    flex-wrap: wrap;
}

.tab-btn {
    padding: 8px 16px;
    border: none;
    background: none;
    border-radius: 6px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    color: #6c757d;
    font-size: 14px;
    display: flex;
    align-items: center;
    border: 1px solid transparent;
}

.tab-btn.active {
    background: var(--gradient-primary) !important;
    color: #ffffff !important;
    border-color: var(--color-primary);
}

.tab-btn:hover:not(.active) {
    background: #f8f9fa;
    border-color: #dee2e6;
}

.tab-count {
    background:#ffffff;
    color: inherit;
    border-radius: 12px;
    padding: 2px 8px;
    font-size: 11px;
    margin-left: 6px;
    font-weight: 600;
}

.tab-btn.active .tab-count {
    background: rgba(255, 255, 255, 0.3);
}

/* Pagination: compact page list; on mobile one swipeable row, clear of the bottom tab bar */
.page-gap {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 24px;
    height: 32px;
    color: #6b7280;
    font-weight: 600;
}

@media (max-width: 768px) {
    .requests-pagination {
        flex-direction: column;
        align-items: stretch !important;
        gap: 10px !important;
        padding-bottom: calc(96px + env(safe-area-inset-bottom, 0px));
    }

    .requests-pagination > span {
        text-align: center;
        font-size: 13px;
        color: #6b7280;
    }

    .requests-pagination .pagination {
        flex-wrap: nowrap !important;
        justify-content: flex-start !important;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        width: fit-content;
        margin: 0 auto;
        max-width: 100%;
        padding: 2px 4px 6px;
    }

    .requests-pagination .pagination::-webkit-scrollbar {
        display: none;
    }

    .requests-pagination .page-item {
        flex-shrink: 0;
    }
}

/* Status filter: tabs on desktop, bottom-sheet picker on mobile */
.filter-mobile {
    display: none;
}

@media (max-width: 768px) {
    .filter-tabs {
        display: none;
    }

    .filter-mobile {
        display: block;
    }
}

/* Converted info styles */
.converted-info {
    padding: 8px;
    background: #f0fdf4;
    border-radius: 6px;
    border: 1px solid #dcfce7;
}

.converted-details {
    margin-left: 24px;
}

/* Modal Styles */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 10000;
    padding: 20px;
}

.modal-content {
    background: white;
    border-radius: 12px;
    width: 100%;
    max-height: 80vh;
    overflow-y: auto;
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 24px;
    border-bottom: 1px solid #e9ecef;
}

.modal-header h5 {
    margin: 0;
    color: #0B0736;
    font-weight: 600;
}

.modal-body {
    padding: 24px;
}

.modal-footer {
    display: flex;
    gap: 12px;
    padding: 20px 24px;
    border-top: 1px solid #e9ecef;
}

.btn {
    padding: 10px 16px;
    border: none;
    border-radius: 6px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 14px;
}

.btn-primary {
    background: var(--gradient-primary) !important;
    color: #ffffff !important;
}

.btn-primary:hover:not(:disabled) {
    background: var(--gradient-primary-hover);
    transform: translateY(-1px);
}

.btn-secondary {
    background: #6c757d;
    color: white;
}

.btn-secondary:hover {
    background: #5a6268;
    transform: translateY(-1px);
}

.btn-success {
    background: #28a745;
    color: white;
}

.btn-success:hover:not(:disabled) {
    background: #218838;
    transform: translateY(-1px);
}

.btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none !important;
}

.form-group {
    margin-bottom: 16px;
}

.form-label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #374151;
}

.form-control {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 14px;
    transition: all 0.3s ease;
    background: white;
}

.form-control:focus {
    outline: none;
    border-color: var(--color-primary);
    box-shadow: 0 0 0 3px rgba(11, 7, 54, 0.1);
}

.form-control.is-invalid {
    border-color: #dc3545;
    box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1);
}

.invalid-feedback {
    display: block;
    width: 100%;
    margin-top: 4px;
    font-size: 12px;
    color: #dc3545;
}

.text-center {
    text-align: center;
}

.spinner-border {
    width: 3rem;
    height: 3rem;
    border-width: 3px;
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

/* Refresh button styles */
.btn-outline-primary {
    border: 1px solid var(--color-primary);
    color: #0B0736;
    background: transparent;
}

.btn-outline-primary:hover:not(:disabled) {
    background: var(--gradient-primary) !important;
    color: #ffffff !important;
    transform: translateY(-1px);
}

.btn-outline-primary:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

/* Table styles */
.table th {
    cursor: pointer;
    user-select: none;
    background: #f8f9fa;
    font-weight: 600;
    color: #374151;
    border-bottom: 2px solid #e9ecef;
}

.table th:hover {
    background: #e9ecef;
}

/* Alert styles */
.alert {
    padding: 12px 16px;
    border-radius: 6px;
    margin-bottom: 16px;
    border: 1px solid transparent;
}

.alert-info {
    background: #e7f3ff;
    border-color: #b3d9ff;
    color: #0066cc;
}

/* Responsive */
@media (max-width: 768px) {
    .stat-card {
        padding: 12px;
    }
    
    .stat-number {
        font-size: 20px;
    }
    
    .filter-tabs {
        gap: 4px;
    }
    
    .tab-btn {
        padding: 6px 12px;
        font-size: 12px;
    }
    
    .converted-info {
        font-size: 0.75rem;
    }
    
    .modal-content {
        margin: 20px;
        width: calc(100% - 40px);
    }
    
    .btn {
        padding: 8px 12px;
        font-size: 12px;
    }
}
.btn{
        max-width: 235px;
}
/* Dropdown styles */
.dropdown .btn{
    border: 1px solid #6c757d;
}
.dropdown-toggle::after {
    margin-left: 0.5em;
}

.dropdown-menu {
    border-radius: 8px;
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    border: 1px solid rgba(0, 0, 0, 0.1);
}

.dropdown-item {
    padding: 0.5rem 1rem;
    display: flex;
    align-items: center;
    transition: background-color 0.2s;
}

.dropdown-item:hover {
    background-color: #f8f9fa;
}

.dropdown-item.text-danger:hover {
    background-color: #f8d7da;
}
.dropdown-toggle::after{
    content: '' !important;
    display: none !important;
}
.tab-btn{
    background-color: #eeeeee;
}
.dropdown-menu{
    padding: 0px !important;
}
.request-time.viewing {
  display: block;
  font-size: 12px;
  color: #666;
  margin-top: 2px;
}

.review-display {
    max-width: 320px;
    min-width: 180px;
}

.rejection-reason-cell {
    display: block;
    max-width: 360px;
    white-space: pre-wrap;
    word-break: break-word;
    color: #991b1b !important;
}

.review-text {
    font-style: italic;
    color: #495057;
    background: #f8f9fa;
    padding: 8px 12px;
    border-radius: 6px;
    border-left: 3px solid #28a745;
    font-size: 13px;
    line-height: 1.4;
    word-break: break-word;
    white-space: pre-wrap;
    overflow: visible;
    max-height: none;
}

/* زر Add Review */
.btn-outline-success {
    border: 1px solid #28a745;
    color: #28a745;
    font-size: 13px;
    padding: 4px 12px;
    transition: all 0.3s ease;
}

.btn-outline-success:hover {
    background: #28a745;
    color: white;
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(40, 167, 69, 0.2);
}

.btn-outline-success:active {
    transform: translateY(0);
}
.card.basic-data-table tbody tr td span:last-child {
    font-weight: 500 !important;
    font-size: 15px !important;
    color: #000 !important;
        display: block;

}
</style>
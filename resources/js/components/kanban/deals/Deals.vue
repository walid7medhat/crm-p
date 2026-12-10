<template>
  <div class="deals-tab-content deal-figma-ui" :class="{ 'deals-tab-content--mobile': kanbanIsMobile, 'deals-tab-content--list': boardView === 'list' }">
    <!-- Desktop board head (same as the leads board): quick stats + Kanban/List switch.
         Shown above both views; the list view has no switch of its own. -->
    <div v-if="!kanbanIsMobile" class="board-head">
      <section v-if="loading && columns.length === 0" class="lfs" aria-hidden="true">
        <span v-for="n in 4" :key="'stat-sk-' + n" class="lfs-pill lfs-pill--skeleton" />
      </section>
      <section v-else class="lfs" role="group" aria-label="Deal summary">
        <span class="lfs-label">Deals</span>
        <span class="lfs-pill" :title="`${boardSummary.total} deals`">
          <iconify-icon icon="lucide:handshake" class="lfs-pill__icon" />
          <span class="lfs-pill__label">Total</span>
          <span class="lfs-pill__count">{{ boardSummary.total.toLocaleString() }}</span>
        </span>
        <span class="lfs-pill lfs-pill--value" title="Total value of all deals">
          <iconify-icon icon="lucide:wallet" class="lfs-pill__icon" />
          <span class="lfs-pill__label">Value</span>
          <span class="lfs-pill__count">{{ formatCompactAed(boardSummary.value) }}</span>
        </span>
        <template v-if="boardSummary.hasResult">
          <span class="lfs-divider" aria-hidden="true" />
          <span class="lfs-label">Result</span>
          <span class="lfs-pill lfs-pill--won">
            <iconify-icon icon="lucide:trophy" class="lfs-pill__icon" />
            <span class="lfs-pill__label">Won</span>
            <span class="lfs-pill__count">{{ boardSummary.won.toLocaleString() }}</span>
          </span>
          <span class="lfs-pill lfs-pill--lost">
            <iconify-icon icon="lucide:circle-x" class="lfs-pill__icon" />
            <span class="lfs-pill__label">Lost</span>
            <span class="lfs-pill__count">{{ boardSummary.lost.toLocaleString() }}</span>
          </span>
        </template>
      </section>
      <div class="board-view-switch" role="tablist" aria-label="Deal layout">
        <button
          type="button"
          class="board-view-switch__btn"
          role="tab"
          :aria-selected="boardView === 'kanban'"
          :class="{ 'is-active': boardView === 'kanban' }"
          aria-label="Kanban view"
          title="Kanban"
          @click="setBoardView('kanban')"
        >
          <iconify-icon icon="lucide:columns-3" aria-hidden="true" />
        </button>
        <button
          type="button"
          class="board-view-switch__btn"
          role="tab"
          :aria-selected="boardView === 'list'"
          :class="{ 'is-active': boardView === 'list' }"
          aria-label="List view"
          title="List"
          @click="setBoardView('list')"
        >
          <iconify-icon icon="lucide:list" aria-hidden="true" />
        </button>
      </div>
    </div>

    <DealListView
      v-if="boardView === 'list'"
      ref="dealListViewRef"
      :deal-type="activeTypeTab"
      :filters="mergedListFilters"
      :stages="columns"
      @open-deal="onListOpenDeal"
      @open-person="onListOpenPerson"
      @set-board-view="setBoardView"
    />

    <!-- Kanban board with navigation arrows -->
    <div v-show="boardView === 'kanban'" class="kanban-outer" :class="{ 'kanban-outer--mobile': kanbanIsMobile }">
      <!-- Mobile: one stage at a time, picked from a pill row (same as the leads board). -->
      <div v-if="kanbanIsMobile && columns.length" class="deal-mobile-head">
        <div class="deal-mobile-stages" role="tablist" aria-label="Deal stages">
          <button
            v-for="col in columns"
            :key="'deal-stage-pill-' + col.stage_id"
            type="button"
            role="tab"
            class="deal-mobile-stages__pill"
            :class="{ 'is-active': isActiveMobileStage(col) }"
            :aria-selected="isActiveMobileStage(col) ? 'true' : 'false'"
            @click="selectMobileStage(col.stage_id, $event)"
          >
            <span class="deal-mobile-stages__dot" :style="{ background: col.color }" aria-hidden="true" />
            <span class="deal-mobile-stages__name">{{ col.title }}</span>
            <span class="deal-mobile-stages__count">{{ col.deals_count || 0 }}</span>
          </button>
        </div>
        <div v-if="mobileActiveColumn" class="deal-mobile-summary">
          <span>{{ mobileActiveColumn.title }} · {{ mobileActiveColumn.deals_count || 0 }} deals</span>
          <b>{{ stageValueForColumn(mobileActiveColumn) }}</b>
        </div>
      </div>
      <div
        ref="kanbanContainerRef"
        class="kanban-container"
        :class="{ 'kanban-container--mobile': kanbanIsMobile }"
        @scroll="updateScrollArrows"
        @dragover.prevent="onContainerDragOver"
      >
        <!-- Loading state -->
        <KanbanBoardSkeleton
          v-if="loading && columns.length === 0 && kanbanIsMobile"
          label="Loading deals"
          :columns="shownDealSkeletonColumns"
          class="deal-skeleton--mobile"
        />
        <!-- Desktop: board-shaped placeholder (the board head above is already on screen). -->
        <BoardLoadingSkeleton
          v-else-if="loading && columns.length === 0"
          label="Loading deals"
          variant="deal"
          :columns="shownDealSkeletonColumns"
        />
        
        <!-- Error state -->
        <div v-else-if="error && columns.length === 0" class="kanban-empty-state kanban-error-state">
          <iconify-icon icon="lucide:alert-circle" class="kanban-empty-icon"></iconify-icon>
          <p class="kanban-empty-title">Could not load stages</p>
          <p class="kanban-empty-text">{{ error }}</p>
          <button type="button" class="kanban-empty-btn" @click="fetchDeals(true)">Try again</button>
        </div>
        
        <!-- No stages yet -->
        <div v-else-if="!loading && columns.length === 0" class="kanban-empty-state">
          <iconify-icon icon="lucide:columns-3" class="kanban-empty-icon"></iconify-icon>
          <p class="kanban-empty-title">No stages yet</p>
          <p class="kanban-empty-text">Configure deal stages in settings.</p>
        </div>
        
        <!-- Draggable Columns -->
        <draggable 
          v-else 
          v-model="columns" 
          item-key="stage_id" 
          class="kanban-wrapper kanban-wrapper-tight d-flex h-100" 
          :group="'deals-columns'"
          handle=".column-header"
          :disabled="kanbanIsMobile"
          :delay="200"
          :delay-on-touch-only="true"
          :ghost-class="'ghost'" 
          :drag-class="'dragging'"
        >
          <template #item="{ element: column }">
            <!-- Not v-show: Bootstrap's d-flex is display:flex !important and beats it. -->
            <div
              class="kanban-column radius-12 d-flex flex-column"
              :class="{ 'kanban-column--mobile-hidden': !isDealColumnVisibleOnMobile(column) }"
              :style="{ '--column-color': column.color }"
            >
              <div class="p-0 overflow-hidden shadow-none border-0 bg-transparent h-100 d-flex flex-column">
                <div class="card-body p-0 d-flex flex-column h-100">
                  <!-- Column Header with editing capability -->
                  <div
                    class="column-header d-flex align-items-center justify-content-between cursor-move flex-shrink-0"
                    :class="{ 'column-header--solid': !kanbanIsMobile }"
                    :style="kanbanIsMobile
                      ? { background: column.headerBg }
                      : { backgroundColor: column.color || 'var(--color-primary)', color: stageTextOn(column.color) }"
                  >
                    <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                      <span
                        v-if="!kanbanIsMobile"
                        class="column-header__dot"
                        :style="{ backgroundColor: stageTextOn(column.color) }"
                        aria-hidden="true"
                      />
                      <div v-if="editingStageId !== column.stage_id" class="header-title-wrapper" @click="startEditingStage(column)">
                        <p class="header-title">{{ column.title }}</p>
                      </div>
                      <input 
                        v-else
                        v-model="editingStageTitle"
                        @keyup.enter="saveStageName(column)"
                        @keyup.esc="cancelEditingStage"
                        @blur="saveStageName(column)"
                        class="header-title-input"
                        ref="stageTitleInput"
                        type="text"
                      />
                    </div>
                    <div
                      v-if="editingStageId !== column.stage_id"
                      class="column-header__metrics"
                      :title="`${column.deals_count || 0} deals · ${stageValueForColumn(column)}`"
                    >
                      <span class="column-metric column-metric--count">{{ column.deals_count || 0 }}</span>
                      <span class="column-metric-sep" aria-hidden="true">·</span>
                      <span class="column-metric column-metric--value">{{ stageValueForColumn(column) }}</span>
                    </div>
                  </div>

                  <!-- Column Content: deal cards (empty columns stay minimal, like leads) -->
                  <div class="column-content column-content-scrollable p-6 flex-grow-1 d-flex flex-column">
                    <draggable 
                      v-model="column.deals" 
                      :group="'deals-' + activeTypeTab" 
                      item-key="id"
                      class="tasks-list flex-grow-1 min-height-cards" 
                      :disabled="kanbanIsMobile"
                      :delay="200"
                      :delay-on-touch-only="true"
                      :ghost-class="'ghost'"
                      :drag-class="'dragging'"
                      @start="onDealDragStart"
                      @end="onDealDragEnd"
                      @move="onMoveDeal"
                      @change="(evt) => onDealDragChange(evt, column)"
                    >
                      <template #item="{ element: deal }">
                        <div
                          class="kanban-card kanban-card-figma bg-white radius-12 cursor-pointer"
                          :class="{
                            'mobile-pressing': mobilePressState.dealId === deal.id && mobilePressState.isPressing,
                            'mobile-action-origin': mobileActionSheet.visible && mobileActionSheet.deal?.id === deal.id
                          }"
                          @click="onDealCardTap(deal, column)"
                          @touchstart.passive="onDealTouchStart($event, deal, column)"
                          @touchmove.passive="onDealTouchMove($event)"
                          @touchend="onDealTouchEnd"
                          @touchcancel="onDealTouchCancel"
                        >
                          <!-- Mobile deal card (same layout family as the mobile lead card). -->
                          <div v-if="kanbanIsMobile" class="mdeal">
                            <div class="mdeal__head">
                              <p class="mdeal__title mb-0" :title="deal.deal_name">{{ deal.deal_name || 'Untitled Deal' }}</p>
                              <span v-if="Number(deal.deal_total_amount) > 0" class="mdeal__price">{{ formatCompactAed(deal.deal_total_amount) }}</span>
                            </div>
                            <p class="mdeal__meta mb-0">
                              Created {{ formatDealCardCreated(deal.created_at) }}<template v-if="deal.source"> · {{ deal.source }}</template>
                            </p>
                            <div v-if="deal.buyer_name" class="mdeal__client">
                              <span class="mdeal__avatar" aria-hidden="true">{{ dealInitials(deal.buyer_name) }}</span>
                              <div class="mdeal__client-copy">
                                <p class="mdeal__client-name mb-0">{{ deal.buyer_name }}</p>
                                <p class="mdeal__client-role mb-0">Buyer</p>
                              </div>
                            </div>
                            <div class="mdeal__foot">
                              <span
                                v-if="hasResponsiblePerson(deal)"
                                class="mdeal__person"
                                @click.stop="openPersonProfile(deal, 'responsible', $event)"
                              >
                                <img
                                  v-if="deal.responsible_person?.avatar && !brokenDealAvatars[deal.id]"
                                  :src="deal.responsible_person.avatar"
                                  alt=""
                                  class="mdeal__person-avatar"
                                  @error="brokenDealAvatars[deal.id] = true"
                                />
                                <span v-else class="mdeal__person-avatar mdeal__person-avatar--fallback" aria-hidden="true">
                                  <iconify-icon icon="lucide:user-round" />
                                </span>
                                <span class="mdeal__person-name">{{ deal.responsible_person?.name }}</span>
                              </span>
                              <span v-else aria-hidden="true" />
                              <span class="mdeal__when">{{ formatDealCardAgo(getAssignedTimestamp(deal)) }}</span>
                            </div>
                          </div>
                          <!-- Desktop deal card: same layout as the desktop lead card (leads.vue). -->
                          <template v-else>
                          <div class="task-header d-flex align-items-center gap-2 min-w-0">
                            <p class="task-title flex-grow-1 mb-0 min-w-0 text-truncate" :title="deal.deal_name">{{ deal.deal_name || 'Untitled Deal' }}</p>
                            <span
                              v-if="Number(deal.deal_total_amount) > 0"
                              class="deal-price-tag"
                              :title="`Deal amount ${formatCompactAed(deal.deal_total_amount)}`"
                            >
                              <iconify-icon icon="lucide:wallet" aria-hidden="true" />
                              {{ formatCompactAed(deal.deal_total_amount) }}
                            </span>
                          </div>

                          <div class="task-info">
                            <div v-if="deal.buyer_name" class="client-name" :title="`Buyer: ${deal.buyer_name}`">
                              <span class="client-name-text">{{ deal.buyer_name }}</span>
                            </div>
                            <div v-if="deal.parent?.name || deal.created_at" class="card-meta">
                              <span
                                v-if="deal.parent?.name"
                                class="card-meta-item card-meta-item--by"
                                :title="`Assigned by ${deal.parent.name}`"
                              ><span class="card-meta-label">by</span> {{ deal.parent.name }}</span>
                              <span
                                v-if="deal.created_at"
                                class="card-meta-item card-meta-item--fixed"
                                :title="`Created ${formatDealCardCreated(deal.created_at)}`"
                              ><span class="card-meta-label">at</span> {{ formatDealCardCreated(deal.created_at) }}</span>
                            </div>
                            <div v-if="deal.assigned_at" class="req-row">
                              <span class="req-item" :title="`Assigned ${formatDate(deal.assigned_at)}`">
                                <iconify-icon icon="lucide:calendar-check" aria-hidden="true" />
                                <span>Assigned {{ formatDealShortDate(deal.assigned_at) }}</span>
                              </span>
                            </div>
                          </div>

                          <div
                            v-if="hasResponsiblePerson(deal) || deal.source || dealLastUpdated(deal)"
                            class="card-foot"
                          >
                            <div v-if="hasResponsiblePerson(deal)" class="card-foot-person">
                              <div
                                class="person-hover-anchor"
                                @mouseenter.stop="showPersonHoverCard(deal, 'responsible')"
                                @mouseleave.stop="hidePersonHoverCard"
                                @click.stop="openPersonProfile(deal, 'responsible', $event)"
                              >
                                <img
                                  v-if="deal.responsible_person?.avatar && !brokenDealAvatars[deal.id]"
                                  :src="deal.responsible_person.avatar"
                                  alt=""
                                  class="avatar-sm rounded-circle"
                                  @error="brokenDealAvatars[deal.id] = true"
                                />
                                <span v-else class="card-foot-avatar" aria-hidden="true">
                                  <iconify-icon icon="lucide:user-round" />
                                </span>
                                <transition name="person-hover-pop">
                                  <div
                                    v-if="isPersonHoverVisible(deal, 'responsible') && activePersonHover?.data"
                                    class="person-hover-card"
                                    @mouseenter.stop="cancelPersonHoverHide"
                                    @mouseleave.stop="hidePersonHoverCard"
                                    @click.stop="openPersonProfile(deal, 'responsible', $event)"
                                  >
                                    <div class="person-hover-head">
                                      <img
                                        v-if="activePersonHover.data.avatar"
                                        :src="activePersonHover.data.avatar"
                                        alt=""
                                        class="person-hover-avatar"
                                      />
                                      <div v-else class="person-hover-avatar person-hover-avatar-fallback d-flex align-items-center justify-content-center">
                                        <iconify-icon icon="solar:user-bold" class="text-neutral-600" />
                                      </div>
                                      <div class="person-hover-head-text">
                                        <div class="person-hover-name">{{ activePersonHover.data.name }}</div>
                                        <div class="person-hover-role">{{ activePersonHover.data.position }}</div>
                                      </div>
                                    </div>
                                    <div class="person-hover-line"><span>Reports To</span><b>{{ activePersonHover.data.manager }}</b></div>
                                    <div class="person-hover-line"><span>Branch</span><b>{{ activePersonHover.data.branch }}</b></div>
                                  </div>
                                </transition>
                              </div>
                              <span
                                class="card-foot-name"
                                :title="deal.responsible_person?.name || ''"
                                @mouseenter.stop="showPersonHoverCard(deal, 'responsible')"
                                @mouseleave.stop="hidePersonHoverCard"
                                @click.stop="openPersonProfile(deal, 'responsible', $event)"
                              >{{ deal.responsible_person?.name }}</span>
                            </div>
                            <div class="card-foot-end">
                              <span
                                v-if="dealLastUpdated(deal)"
                                class="card-foot-activity-date"
                                :title="`Last updated ${formatDate(dealLastUpdated(deal))}`"
                              >{{ formatDealCardAgo(dealLastUpdated(deal)) }}</span>
                              <span v-if="deal.source" class="card-foot-source" :title="deal.source">
                                <LeadSourceMark :source="deal.source" />
                              </span>
                            </div>
                          </div>
                          </template>
                        </div>
                      </template>
                        <template #footer>
                        <div v-if="column.hasMoreDeals || column.loadingMore" class="py-3 text-center">
                          <div v-if="column.loadingMore" class="d-flex justify-content-center align-items-center gap-2">
                            <div class="spinner-border spinner-border-sm text-primary" role="status">
                              <span class="visually-hidden">Loading...</span>
                            </div>
                            <span class="text-muted small">Loading more deals...</span>
                          </div>
                          <!-- Kept mounted while a page loads: re-creating it left the
                               IntersectionObserver watching a detached node, so loading
                               stopped after the first extra page. -->
                          <div v-if="column.hasMoreDeals" :id="`sentinel-${column.stage_id}`" class="sentinel-trigger" style="height: 10px;"></div>
                        </div>
                        <div v-if="!column.hasMoreDeals && column.deals.length > 0" class="text-center py-2">
                          <!--<span class="text-muted small">No more deals to load</span>-->
                        </div>
                      </template>
                    </draggable>
                  </div>
                </div>
              </div>
            </div>
          </template>
        </draggable>
      </div>

      <!-- Navigation arrows -->
      <template v-if="!loading && !error && columns.length > 0">
        <div
          v-show="showLeftZone"
          class="kanban-nav-zone kanban-nav-zone-left"
          title="Move left"
          @mouseenter="startScrollLeft"
          @mouseleave="stopScroll"
        >
          <span class="kanban-nav-arrow kanban-nav-arrow-left">
            <iconify-icon icon="lucide:chevron-left" class="kanban-nav-arrow-icon" />
          </span>
        </div>
        <div
          v-show="showRightZone"
          class="kanban-nav-zone kanban-nav-zone-right"
          title="Move right"
          @mouseenter="startScrollRight"
          @mouseleave="stopScroll"
        >
          <span class="kanban-nav-arrow kanban-nav-arrow-right">
            <iconify-icon icon="lucide:chevron-right" class="kanban-nav-arrow-icon" />
          </span>
        </div>
      </template>
    </div>

    <!-- Modals -->
    <ViewDealModal
      v-model="showViewDealModal"
      :deal="selectedDeal"
      @deal-updated="handleDealUpdatedFromModal"
      @deal-deleted="handleDeletedDeal"
      @stage-change-request="handleStageChangeFromModal"
        :auto-edit-section="autoEditSection"
        
    />

    <div
      v-if="mobileActionSheet.visible"
      class="mobile-action-sheet-overlay"
      @click="closeMobileActionSheet"
    >
      <div class="mobile-action-sheet" @click.stop>
        <div class="mobile-action-sheet-handle"></div>
        <div class="mobile-action-sheet-title">
          {{ mobileActionSheet.deal?.deal_name || 'Deal actions' }}
        </div>

        <button
          type="button"
          class="mobile-action-item"
          :class="{ active: mobileActionSheet.mode === 'assign' }"
          @click="mobileActionSheet.mode = 'assign'"
        >
          <iconify-icon icon="lucide:user-plus" />
          Assign
        </button>

        <button
          type="button"
          class="mobile-action-item"
          :class="{ active: mobileActionSheet.mode === 'stage' }"
          @click="mobileActionSheet.mode = 'stage'"
        >
          <iconify-icon icon="lucide:move-right" />
          Move to stage
        </button>

        <div v-if="mobileActionSheet.mode === 'assign'" class="mobile-action-panel">
          <div class="mobile-action-panel-title">Select responsible person</div>
          <input
            v-model="mobileResponsibleQuery"
            type="search"
            class="form-control form-control-sm mb-2"
            placeholder="Search by name, email, or phone"
          />
          <div v-if="mobileResponsibleLoading" class="mobile-action-loading">Loading...</div>
          <button
            v-for="person in mobileResponsibleOptions"
            :key="person.id"
            type="button"
            class="mobile-list-item"
            @click="assignDealFromMobileSheet(person.id)"
          >
            <span class="text-truncate">{{ person.name }}</span>
          </button>
        </div>

        <div v-if="mobileActionSheet.mode === 'stage'" class="mobile-action-panel">
          <div class="mobile-action-panel-title">Select stage</div>
          <button
            v-for="stage in mobileStageOptions"
            :key="stage.stage_id"
            type="button"
            class="mobile-list-item"
            @click="moveDealFromMobileSheet(stage)"
          >
            <span class="text-truncate">{{ stage.title }}</span>
          </button>
        </div>
      </div>
    </div>
    
    <CompleteStageFieldsModal
      :show="showCompleteFieldsModal"
      :deal-id="pendingCompleteFields?.dealId"
      :deal-type="pendingCompleteFields?.dealData?.deal_type || activeTypeTab"
      :target-stage-id="pendingCompleteFields?.targetStageId"
      :target-stage-name="pendingCompleteFields?.targetStageName"
      :target-stage-order="pendingCompleteFields?.targetStageOrder"
      :missing-fields="pendingCompleteFields?.missingFields || []"
      :missing-fields-grouped="pendingCompleteFields?.missingFieldsGrouped || { sections: [] }"
      :missing-fields-grouped-by-stage="pendingCompleteFields?.missingFieldsGroupedByStage || { stages: [] }"
      :grouped-missing="pendingCompleteFields?.groupedMissing || { sections: [], by_stage: [] }"
      :deal="pendingCompleteFields?.dealData || null"
      @save="handleCompleteFieldsSave"
      @closed="clearPendingCompleteFields"
      @open-deal="openDealById"
    />
    
    <StageChangeReasonModal
      ref="stageChangeReasonModal"
      :dealId="pendingStageChange?.dealId"
      :targetStageId="pendingStageChange?.targetStageId"
      :targetStageName="pendingStageChange?.targetStageName"
      :targetStageOrder="pendingStageChange?.targetStageOrder"
      :required-fields="pendingCompleteFields?.requiredFields || []" 
      @submit="handleStageChangeWithReason"
      @closed="clearPendingStageChange"
    />

    <!-- Stage Edit Modal -->
    <div v-if="showStageModal" class="stage-modal-overlay" @click.self="closeStageModal">
      <div class="stage-modal">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h6 class="mb-0">
            {{ isEditingStage ? 'Edit Stage' : 'Create Stage' }}
          </h6>
          <button type="button" class="btn-close" @click="closeStageModal"></button>
        </div>

        <!-- Stage Title -->
        <div class="form-group mb-3">
          <label class="form-label fw-semibold mb-1">Stage Title</label>
          <input
            type="text"
            v-model="stageForm.name"
            class="form-control"
            placeholder="Enter stage name"
          />
        </div>
        
        <!-- Stage Color -->
       <div class="form-group">
                <label class="form-label">Stage Color</label>
            
                <div class="color-field-wrapper">

                                <!-- hex input -->
                   
                    <input
                    placeholder="#000000"
                        type="color"
                        v-model="stageForm.color"
                        class="form-control"
                    />

                    <input
                        ref="colorInput"
                        type="color"
                        v-model="stageForm.color"
                        class="hidden-color-input"
                    />

                </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
          <button class="btn btn-light" @click="closeStageModal">
            Cancel
          </button>
          <button class="btn btn-primary" @click="saveStage" :disabled="!stageForm.name.trim()">
            Save
          </button>
        </div>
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
import { ref, computed, onMounted, onUnmounted, nextTick, watch, inject } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { setDealQuery, clearDealQuery } from '@/composables/useDealViewModal.js'
import draggable from 'vuedraggable'
import KanbanBoardSkeleton from '../KanbanBoardSkeleton.vue'
import BoardLoadingSkeleton from '../BoardLoadingSkeleton.vue'
import axios, { getApiErrorMessage } from '@/plugins/axios'
import { markKanbanReady } from '@/composables/useKanbanReady.js'
import { useIntersectionObserver } from '@vueuse/core' 
import Swal from 'sweetalert2'
import ViewDealModal from './ViewDealModal.vue'
import DealListView from './DealListView.vue'
import StageChangeReasonModal from './StageChangeReasonModal.vue'
import CompleteStageFieldsModal from './CompleteStageFieldsModal.vue'
import { useStageTransition } from '@/composables/useStageTransition'
import ProfilePopup from '../shared/ProfilePopup.vue'
import LeadSourceMark from '../leadList/LeadSourceMark.vue'
import {
  getDealColumnHeaderStyle,
  resolveDealStageStyle,
} from '@/config/dealStageStyles.js'
import { DEAL_TYPE_KEY } from '@/composables/useLayoutNavigation.js'

const props = defineProps({
  filters: {
    type: Object,
    default: () => ({})
  }
})
const viewDealModalRef = ref(null)
const autoEditSection = ref(null)
// تعريف emit مرة واحدة فقط مع جميع الأحداث
const emit = defineEmits(['update:deals', 'deal-moved', 'deal-type-change', 'deal-created'])
const openDealModal = async (dealData) => {
    console.log('🎯 Opening deal modal with data:', dealData)
    
    const newDealType = dealData.deal_type || 'primary'
    
    if (activeTypeTab.value !== newDealType) {
        console.log(`Switching from ${activeTypeTab.value} to ${newDealType}`)
        try {
            localStorage.setItem(DEAL_TYPE_KEY, newDealType)
        } catch {
            /* ignore */
        }
        activeTypeTab.value = newDealType
        // Ensure board stages for this deal type load (queued if a fetch is already running).
        fetchDeals(true).catch(() => {})
    } else if (!columns.value.length) {
        fetchDeals(true).catch(() => {})
    }
    
    selectedDeal.value = {
        ...dealData,
        deal_type: newDealType,
        stageId: dealData.stage_id,
        stageTitle: dealData.stage?.name,
        stage: dealData.stage
    }
    
    const editSection = newDealType === 'rental' ? 'tenant_details' : 'buyer_details'
    autoEditSection.value = editSection
    await nextTick()
    showViewDealModal.value = true
}
const handleDealCreated = (createdDeal) => {
    console.log('Deal created event received in deals component:', createdDeal)
    openDealModal(createdDeal)
}
const {
  checkStageRequirements,
  changeStage,
  updateAndChangeStage,
  normalizeMissingFromError,
} = useStageTransition()

function readStoredDealType() {
  try {
    const stored = localStorage.getItem(DEAL_TYPE_KEY)
    if (stored && ['primary', 'secondary', 'rental'].includes(stored)) return stored
  } catch {
    /* ignore */
  }
  return 'primary'
}

const activeTypeTab = ref(readStoredDealType())

function onExternalDealTypeChange(e) {
  const typeId = e?.detail
  if (!typeId || typeId === activeTypeTab.value) return
  switchTab(typeId)
}
const showViewDealModal = ref(false)
const selectedDeal = ref(null)
// Start as loading: the first fetch runs right after mount, so "No stages yet" must not flash.
const loading = ref(true)
const error = ref(null)
const stagesData = ref([])

// Stage names/colours from the last visit (per deal type) so the skeleton looks like the board.
const DEAL_STAGE_SHELLS_KEY = 'deal_board_stage_shells_v1'
function readDealStageShells(typeId) {
  try {
    const all = JSON.parse(localStorage.getItem(DEAL_STAGE_SHELLS_KEY) || '{}')
    return Array.isArray(all?.[typeId]) ? all[typeId] : []
  } catch {
    return []
  }
}
function saveDealStageShells(typeId, stages) {
  try {
    const all = JSON.parse(localStorage.getItem(DEAL_STAGE_SHELLS_KEY) || '{}') || {}
    // color: gradient for the mobile placeholder; solid: stage colour for the desktop one.
    all[typeId] = stages.map((s) => ({ title: s.title, color: s.headerGradient || s.color || '', solid: s.color || '' }))
    localStorage.setItem(DEAL_STAGE_SHELLS_KEY, JSON.stringify(all))
  } catch {
    /* ignore */
  }
}
const dealSkeletonColumns = computed(() => {
  const shells = readDealStageShells(activeTypeTab.value)
  return shells.length ? shells : 5
})
// Mobile shows one stage at a time, so it loads as one full-width column (not a desktop row).
const shownDealSkeletonColumns = computed(() => {
  const cols = dealSkeletonColumns.value
  if (!kanbanIsMobile.value) return cols
  return Array.isArray(cols) ? cols.slice(0, 1) : 1
})
const kanbanContainerRef = ref(null)
const scrollInterval = ref(null)
const showLeftZone = ref(true)
const showRightZone = ref(true)
const kanbanIsMobile = inject('kanbanIsMobile', ref(false))
const LONG_PRESS_MS = 420
const TOUCH_MOVE_THRESHOLD = 10
const suppressTapUntil = ref(0)
const mobileResponsibleLoading = ref(false)
const mobileResponsibleOptions = ref([])
const mobileResponsibleQuery = ref('')
let mobileResponsibleTimer = null
const mobilePressState = ref({
  timer: null,
  startX: 0,
  startY: 0,
  isPressing: false,
  isLongPress: false,
  dealId: null,
  deal: null,
  column: null,
})
const mobileActionSheet = ref({
  visible: false,
  mode: null, // assign | stage
  deal: null,
  column: null,
})

// Real-time updates
const echoListeners = ref([])
let dealEchoInitTimer = null
const pollingInterval = ref(null)
const isFetching = ref(false)
const pendingFetchDeals = ref(false)
const fetchWaiters = ref([])
const abortController = ref(null)
const fetchDebounceTimer = ref(null)

// Stage editing
const editingStageId = ref(null)
const editingStageTitle = ref('')
const stageTitleInput = ref(null)

// Stage change with reason
const stageChangeReasonModal = ref(null)
const pendingStageChange = ref(null)

// Complete required fields before stage change
const showCompleteFieldsModal = ref(false)
const pendingCompleteFields = ref(null)


const showStageChangeModal = ref(false)


function formatDate(dateString) {
    if (!dateString) return ''
    const date = new Date(dateString)
    const options = { month: 'short', day: 'numeric', year: 'numeric' }
    const formattedDate = date.toLocaleDateString('en-US', options)
    const formattedTime = date.toLocaleTimeString('en-US', {
        hour: 'numeric',
        minute: '2-digit',
        hour12: true
    })
    return `${formattedDate}  |  ${formattedTime}`
}

const blockedMove = ref(false)

function onMoveDeal(evt) {
  if (kanbanIsMobile.value) return true

  // إذا كان هناك مودال مفتوح، امنع الحركة
  if (showCompleteFieldsModal.value || pendingStageChange.value) {
    return false
  }

  // اسمح بالحركة دائماً، وسيتم التعامل مع التحقق في onDealDragChange
  return true
}
// Stage modal for editing
const showStageModal = ref(false)
const isEditingStage = ref(false)
const stageForm = ref({
  id: null,
  name: '',
  color: null
})

const typeTabs = [
  { id: 'primary', name: 'Primary', icon: 'lucide:layout-grid' },
  { id: 'secondary', name: 'Secondary', icon: 'lucide:calendar' },
  { id: 'rental', name: 'Rental', icon: 'lucide:building-2' }
]

// Get user from storage
const getUserFromStorage = () => {
  try {
    const userData = localStorage.getItem('user')
    return userData ? JSON.parse(userData) : null
  } catch (error) {
    console.error('Error getting user from storage:', error)
    return null
  }
}

const user = ref(getUserFromStorage())

// Check if user is admin or super_admin
const isAdminOrSuperAdmin = computed(() => {
  if (!user.value) return false
  return user.value.roles?.includes('super_admin') || user.value.roles?.includes('admin')
})

const SCROLL_SPEED = 10
const SCROLL_TICK_MS = 16
const isDealDragging = ref(false)
const dragPointerX = ref(null)
let dragAutoScrollRaf = null
const DRAG_SCROLL_EDGE_THRESHOLD = 220
const DRAG_SCROLL_MAX_SPEED = 10

const showProfilePopup = ref(false)
const profileUserId = ref(null)
const profileTriggerType = ref(null)
const activePersonHover = ref(null)
const personHoverHideTimer = ref(null)

const openPersonProfile = (task, type, event) => {
    if (event) event.stopPropagation()
    
    const person = type === 'assigned' ? task?.parent : task?.responsible_person
    if (!person?.id) return
    
    profileUserId.value = person.id
    profileTriggerType.value = type
    showProfilePopup.value = true
}

const closeProfilePopup = () => {
    showProfilePopup.value = false
    profileUserId.value = null
}

const normalizePersonHoverData = (person, task = {}, type = 'responsible', fallbackName = 'Unknown') => {
    const name = person?.name || person?.full_name || fallbackName
    const position = person?.position || person?.designation || person?.job_title || person?.role_name || person?.role || 'Team Member'
    const manager =
    person?.parent_name ||
    person?.admin_parent_name ||
    person?.manager_name ||
    person?.team_lead_name ||
    'Not specified'
    // branch_name/branch must outrank admin_parent_name — the latter is a *person's*
    // name (the admin-hierarchy parent, same source used for "manager" above), not a
    // branch/office label. With it ahead of branch_name, any responsible person with
    // an empty office_name silently showed their manager's name in the Branch field.
    const branch =
        person?.office_name ||
        person?.branch_name ||
        person?.branch?.name ||
        person?.admin_parent_name ||
        'Not specified'
    const avatar = person?.avatar || person?.image || person?.photo || ''
    return { name, position, manager, branch, avatar }
}

const showPersonHoverCard = (task, type) => {
    cancelPersonHoverHide()
    const person = type === 'assigned' ? task?.parent : task?.responsible_person
    const fallbackName = type === 'assigned' ? (task?.parent?.name || 'Assigned By') : (task?.responsible_person?.name || 'Responsible Person')
    activePersonHover.value = {
        leadId: task?.id,
        type,
        data: normalizePersonHoverData(person, task, type, fallbackName),
    }

    // Deal payloads don't carry the employee-profile designation (`position`) — load the
    // user's profile so the card shows the designation first, then the role.
    if (person?.id && person?.position === undefined) {
        enrichPersonHoverFromApi(Number(person.id), task?.id, type, person, task, fallbackName)
    }
}

// One /users/{id} request per person for the whole page.
const personHoverDetailsCache = new Map()

const enrichPersonHoverFromApi = async (userId, dealId, type, basePerson, task, fallbackName) => {
    try {
        let user = personHoverDetailsCache.get(userId)
        if (!user) {
            const response = await axios.get(`/users/${userId}`)
            const payload = response.data?.data
            user = payload?.data && typeof payload.data === 'object' ? payload.data : payload
            if (user?.id) {
                personHoverDetailsCache.set(userId, user)
            }
        }
        if (!user?.id) return
        // The user may have moved to another card while the request was in flight.
        if (activePersonHover.value?.leadId !== dealId || activePersonHover.value?.type !== type) return

        activePersonHover.value = {
            leadId: dealId,
            type,
            data: normalizePersonHoverData(
                {
                    ...basePerson,
                    position: user.position || user.role_name || basePerson?.role_name,
                    parent_name: basePerson?.parent_name || user.parent_name,
                    branch_name: basePerson?.branch_name || user.branch,
                },
                task,
                type,
                fallbackName,
            ),
        }
    } catch {
        // Keep the card as-is (role fallback) if the profile can't be loaded.
    }
}

const hidePersonHoverCard = () => {
    cancelPersonHoverHide()
    personHoverHideTimer.value = setTimeout(() => {
        activePersonHover.value = null
    }, 90)
}

const cancelPersonHoverHide = () => {
    if (personHoverHideTimer.value) {
        clearTimeout(personHoverHideTimer.value)
        personHoverHideTimer.value = null
    }
}

const isPersonHoverVisible = (task, type) => {
    return activePersonHover.value?.leadId === task?.id && activePersonHover.value?.type === type
}

const hasResponsiblePerson = (deal) => {
    return !!(deal?.responsible_person?.name || deal?.responsible_person?.avatar)
}

// Get full avatar URL
function getAvatarUrl(path) {
  if (!path) return ''
  if (path.startsWith('http')) return path
  return `/storage/${path}`
}

/** Figma card: "Nov 21 | 9:26 PM" */
function formatDealCardCreated(dateString) {
  if (!dateString) return '—'
  const date = new Date(dateString)
  if (Number.isNaN(date.getTime())) return '—'
  const datePart = date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
  const timePart = date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true })
  return `${datePart} | ${timePart}`
}

function formatCompactAed(amount) {
  const num = Number(amount) || 0
  if (num >= 1_000_000) {
    const m = num / 1_000_000
    return `${m >= 10 ? m.toFixed(0) : m.toFixed(1).replace(/\.0$/, '')}M AED`
  }
  if (num >= 1_000) {
    const k = num / 1_000
    return `${k >= 100 ? k.toFixed(0) : k.toFixed(1).replace(/\.0$/, '')}K AED`
  }
  return `${new Intl.NumberFormat('en-AE', { maximumFractionDigits: 0 }).format(num)} AED`
}

function sumDealAmounts(deals) {
  return (deals || []).reduce((acc, deal) => acc + (Number(deal?.deal_total_amount) || 0), 0)
}

/**
 * Stage total: the API's sum over every deal in the stage, plus whatever moved in or out
 * of the loaded cards since (drag, realtime, edits). Loaded cards only as a fallback.
 */
function stageAmountForColumn(column) {
  const loaded = sumDealAmounts(column?.deals)
  const fromApi = Number(column?.total_amount)
  if (column?.total_amount == null || !Number.isFinite(fromApi)) return loaded
  return Math.max(0, fromApi + loaded - (Number(column.loaded_amount_base) || 0))
}

function stageValueForColumn(column) {
  return formatCompactAed(stageAmountForColumn(column))
}

/** Stage header text colour on a solid stage fill (same rule as the leads board). */
function stageTextOn(hex) {
  const raw = String(hex || '').trim().replace('#', '')
  const full = raw.length === 3 ? raw.split('').map((part) => part + part).join('') : raw
  if (!/^[0-9a-fA-F]{6}$/.test(full)) return '#ffffff'
  const r = parseInt(full.slice(0, 2), 16)
  const g = parseInt(full.slice(2, 4), 16)
  const b = parseInt(full.slice(4, 6), 16)
  return (0.299 * r + 0.587 * g + 0.114 * b) / 255 > 0.62 ? '#1c1730' : '#ffffff'
}

/** "3 Dec" (year added when it is not this year). */
function formatDealShortDate(dateString) {
  if (!dateString) return ''
  const date = new Date(dateString)
  if (Number.isNaN(date.getTime())) return ''
  const sameYear = date.getFullYear() === new Date().getFullYear()
  return date.toLocaleDateString('en-GB', sameYear
    ? { day: 'numeric', month: 'short' }
    : { day: 'numeric', month: 'short', year: 'numeric' })
}

function dealLastUpdated(deal) {
  return deal?.updated_at || deal?.created_at || null
}

/** Figma card footer: "21 Dec 2025 | 12:05 PM" (uses best available timestamp from API) */
function getAssignedTimestamp(deal) {
  if (!deal) return null
  return deal.converted_at || deal.updated_at || deal.created_at || null
}

function formatDealCardAssigned(dateString) {
  if (!dateString) return '—'
  const date = new Date(dateString)
  if (Number.isNaN(date.getTime())) return '—'
  const datePart = date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })
  const timePart = date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true })
  return `${datePart} | ${timePart}`
}

// Scroll functions
function updateScrollArrows() {
  const el = kanbanContainerRef.value
  if (!el) return
  const atStart = el.scrollLeft <= 2
  const atEnd = el.scrollWidth - el.clientWidth <= el.scrollLeft + 2
  showLeftZone.value = !atStart
  showRightZone.value = !atEnd
}

function startScrollLeft() {
  stopScroll()
  scrollInterval.value = setInterval(() => {
    const el = kanbanContainerRef.value
    if (!el) return
    el.scrollLeft -= SCROLL_SPEED
  }, SCROLL_TICK_MS)
}

function startScrollRight() {
  stopScroll()
  scrollInterval.value = setInterval(() => {
    const el = kanbanContainerRef.value
    if (!el) return
    el.scrollLeft += SCROLL_SPEED
  }, SCROLL_TICK_MS)
}

function stopScroll() {
  if (scrollInterval.value) {
    clearInterval(scrollInterval.value)
    scrollInterval.value = null
  }
}

function onGlobalPointerMove(event) {
  const x = event?.touches?.[0]?.clientX ?? event?.clientX
  if (typeof x === 'number') {
    dragPointerX.value = x
  }
}

function onContainerDragOver(event) {
  if (!isDealDragging.value) return
  const x = event?.clientX
  if (typeof x === 'number') {
    dragPointerX.value = x
  }
}

function onGlobalDragOver(event) {
  if (!isDealDragging.value) return
  const x = event?.clientX
  if (typeof x === 'number') {
    dragPointerX.value = x
  }
}

function stepDragAutoScroll() {
  if (!isDealDragging.value) {
    dragAutoScrollRaf = null
    return
  }

  const container = kanbanContainerRef.value
  if (container && typeof dragPointerX.value === 'number') {
    const rect = container.getBoundingClientRect()
    const threshold = DRAG_SCROLL_EDGE_THRESHOLD
    const maxSpeed = DRAG_SCROLL_MAX_SPEED
    let delta = 0

    if (dragPointerX.value < rect.left + threshold) {
      const ratio = Math.min(1, (rect.left + threshold - dragPointerX.value) / threshold)
      delta = -Math.ceil(maxSpeed * ratio)
    } else if (dragPointerX.value > rect.right - threshold) {
      const ratio = Math.min(1, (dragPointerX.value - (rect.right - threshold)) / threshold)
      delta = Math.ceil(maxSpeed * ratio)
    }

    if (delta !== 0) {
      container.scrollLeft += delta
      updateScrollArrows()
    }
  }

  dragAutoScrollRaf = requestAnimationFrame(stepDragAutoScroll)
}

function onDealDragStart(event) {
  if (kanbanIsMobile.value) return
  isDealDragging.value = true
  onGlobalPointerMove(event?.originalEvent || event)

  document.addEventListener('pointermove', onGlobalPointerMove, { passive: true })
  document.addEventListener('mousemove', onGlobalPointerMove, { passive: true })
  document.addEventListener('touchmove', onGlobalPointerMove, { passive: true })
  document.addEventListener('dragover', onGlobalDragOver)

  if (!dragAutoScrollRaf) {
    dragAutoScrollRaf = requestAnimationFrame(stepDragAutoScroll)
  }
}

function onDealDragEnd() {
  isDealDragging.value = false
  dragPointerX.value = null
  stopScroll()

  document.removeEventListener('pointermove', onGlobalPointerMove)
  document.removeEventListener('mousemove', onGlobalPointerMove)
  document.removeEventListener('touchmove', onGlobalPointerMove)
  document.removeEventListener('dragover', onGlobalDragOver)

  if (dragAutoScrollRaf) {
    cancelAnimationFrame(dragAutoScrollRaf)
    dragAutoScrollRaf = null
  }
}

// Fetch deals from API
const runtimeFilters = ref({})

const BOARD_VIEW_KEY = 'kanban_deals_board_view'
// Default Deals to kanban for now (do not restore a prior list preference).
const boardView = ref('kanban')
try {
  localStorage.setItem(BOARD_VIEW_KEY, 'kanban')
} catch {
  /* ignore private-mode storage failures */
}
const dealListViewRef = ref(null)

function setBoardView(view) {
  boardView.value = view === 'list' ? 'list' : 'kanban'
  try {
    // Persist kanban only for now so a hard refresh always returns to the board.
    localStorage.setItem(BOARD_VIEW_KEY, 'kanban')
  } catch {
    /* ignore private-mode storage failures */
  }
  window.dispatchEvent(new CustomEvent('kanban-deals-board-view', { detail: boardView.value }))
  if (boardView.value === 'kanban') {
    nextTick(() => {
      updateScrollArrows()
      setupInfiniteScroll()
    })
  } else {
    nextTick(() => dealListViewRef.value?.refresh?.())
  }
}

function onExternalBoardViewChange(event) {
  const next = event?.detail === 'list' ? 'list' : 'kanban'
  if (next === boardView.value) return
  setBoardView(next)
}

// Mobile has no Kanban/List switch (like leads) — always the stage-pill board there.
watch(kanbanIsMobile, (isMobile) => {
  if (isMobile && boardView.value !== 'kanban') setBoardView('kanban')
}, { immediate: true })

const mergedListFilters = computed(() => ({
  ...props.filters,
  ...runtimeFilters.value,
}))

function onListOpenDeal(deal) {
  const stageId = deal?.stage_id || deal?.stage?.id
  const column = columns.value.find((col) => String(col.stage_id) === String(stageId))
  const stageName = deal?.stage?.name || column?.title
  viewDeal({
    ...deal,
    stage_id: stageId,
    stage: stageId
      ? { ...(deal?.stage || {}), id: stageId, name: stageName }
      : deal?.stage,
  }, column || {
    title: stageName,
    stage_id: stageId,
  })
}

function onListOpenPerson({ deal, event }) {
  openPersonProfile(deal, 'responsible', event)
}

function refreshDealListView() {
  if (boardView.value !== 'list') return
  dealListViewRef.value?.refresh?.()
}

// externalFilters: an object → use these filters; null → clear them; left out → keep the
// current ones. (The default used to be null, so every refresh — after a drag, a save,
// the retry button, the queued re-run — silently dropped the active search.)
async function fetchDeals(immediate = false, externalFilters = undefined) {
  if (externalFilters && typeof externalFilters === 'object') {
    runtimeFilters.value = { ...externalFilters }
  } else if (externalFilters === null) {
    runtimeFilters.value = {}
  }

  // If a fetch is already running, queue one more and wait for the queue to settle.
  if (isFetching.value) {
    pendingFetchDeals.value = true
    return new Promise((resolve) => {
      fetchWaiters.value.push(resolve)
    })
  }
  
  // Clear any pending debounce
  if (fetchDebounceTimer.value) {
    clearTimeout(fetchDebounceTimer.value)
    fetchDebounceTimer.value = null
  }
  
  // If not immediate, debounce rapid calls
  if (!immediate) {
    return new Promise((resolve) => {
      fetchDebounceTimer.value = setTimeout(async () => {
        await executeFetchDeals()
        resolve()
      }, 300)
    })
  }
  
  return executeFetchDeals()
}
const loadMoreDealsForColumn = async (column, reset = false) => {
  if (column.loadingMore) return; // منع الطلبات المتكررة
  
  const nextPage = reset ? 1 : (column.currentPage + 1);
  
  // إذا لم يكن هناك المزيد ولا نريد إعادة تعيين، نخرج
  if (!reset && !column.hasMoreDeals) return;

  column.loadingMore = true;
  
  try {
    const response = await axios.get('/deals/get-more/by-stage', { 
      params: {
        stage_id: column.stage_id,
        deal_type: activeTypeTab.value,
        page: nextPage,
        per_page: 10, // عدد الصفقات لكل تحميلة
        ...props.filters,
        ...runtimeFilters.value
      }
    });
    
    const newDeals = response.data.data || [];
    const total = response.data.total || 0;
    
    let addedCount = newDeals.length
    if (reset) {
      // أول تحميل: استبدال الصفقات
      column.deals = newDeals;
      column.currentPage = 1;
      column.loaded_amount_base = sumDealAmounts(newDeals);
    } else {
      // تحميل إضافي: دمج الصفقات الجديدة مع القديمة
      // نمنع تكرار الـ deals عن طريق الـ ID
      const existingIds = new Set(column.deals.map(d => d.id));
      const uniqueNewDeals = newDeals.filter(d => !existingIds.has(d.id));
      addedCount = uniqueNewDeals.length
      column.deals.push(...uniqueNewDeals);
      column.currentPage = nextPage;
      // Already counted in the stage's server total — not a change made on this page.
      column.loaded_amount_base = (Number(column.loaded_amount_base) || 0) + sumDealAmounts(uniqueNewDeals);
    }
    
    // تحديث عدد الصفقات الكلي
    column.deals_count = response.data.total || column.deals.length;
    // A page of ids we already have must not keep the sentinel requesting forever.
    column.hasMoreDeals = addedCount > 0 && column.deals.length < total;
    column.loadingMore = false;
    scheduleSentinelLoad(column);
  } catch (error) {
    console.error(`Error loading deals for stage ${column.stage_id}:`, error);
    showNotification('Failed to load more deals', 'error');
    column.loadingMore = false;
  }
};

function sentinelIsNearViewport(column) {
  const sentinel = document.getElementById(`sentinel-${column.stage_id}`);
  if (!sentinel) return false;
  const rect = sentinel.getBoundingClientRect();
  return rect.top < window.innerHeight + 100 && rect.bottom > 0;
}

function scheduleSentinelLoad(column) {
  nextTick(() => {
    if (!column.hasMoreDeals || column.loadingMore || loading.value) return;
    if (sentinelIsNearViewport(column)) {
      loadMoreDealsForColumn(column, false);
    }
  });
}

// Mobile backup for the observers (same as the leads board): on any page scroll, look up
// the visible stage's sentinel fresh and load its next page when it nears the screen.
let mobileDealScrollRaf = 0;
function checkMobileDealsLoadMore() {
  if (!kanbanIsMobile.value || boardView.value !== 'kanban' || loading.value) return;
  const column = mobileActiveColumn.value;
  if (!column || !column.hasMoreDeals || column.loadingMore) return;
  if (sentinelIsNearViewport(column)) loadMoreDealsForColumn(column, false);
}
function onMobileDealsScroll() {
  if (mobileDealScrollRaf || !kanbanIsMobile.value) return;
  mobileDealScrollRaf = requestAnimationFrame(() => {
    mobileDealScrollRaf = 0;
    checkMobileDealsLoadMore();
  });
}

let infiniteObservers = [];

function disconnectInfiniteObservers() {
  infiniteObservers.forEach((observer) => observer.disconnect());
  infiniteObservers = [];
  if (window._infiniteObservers) {
    window._infiniteObservers.forEach((observer) => observer.disconnect());
    window._infiniteObservers = [];
  }
}

async function executeFetchDeals() {
  if (abortController.value) {
    abortController.value.abort();
  }
  
  abortController.value = new AbortController();
  const requestId = abortController.value
  isFetching.value = true;
  error.value = null;
  if (!columns.value.length) {
    loading.value = true;
  }
  
  try {
    // هذه الجلب الآن يجلب فقط الأعمدة (بدون صفقات) أو الصفقات الأولى للعرض الأولي
    const response = await axios.get('/deals/grouped-by-stage', { 
      params: {
        deal_type: activeTypeTab.value,
        ...props.filters,
        ...runtimeFilters.value,
        per_page: 10 
      },
      signal: requestId.signal,
    });
    
    const payload = response.data?.data ?? response.data
    const stagesList = Array.isArray(payload)
      ? payload
      : (Array.isArray(payload?.data) ? payload.data : [])

    if (response.data?.success === false && stagesList.length === 0) {
      throw new Error(response.data?.message || 'Failed to fetch deals')
    }

    stagesData.value = stagesList.map(stage => {
      const stageStyle = resolveDealStageStyle(activeTypeTab.value, {
        order: stage.order,
        name: stage.stage_name,
      })
      const dealsRaw = stage.deals
      const deals = Array.isArray(dealsRaw)
        ? dealsRaw
        : (Array.isArray(dealsRaw?.data) ? dealsRaw.data : [])
      return {
        stage_id: stage.stage_id,
        order: stage.order,
        title: stage.stage_name,
        headerBg: stageStyle.gradient,
        headerGradient: stageStyle.gradient,
        dotColor: stageStyle.dotColor,
        color: stageStyle.dotColor,
        deals_count: stage.deals_count,
        total_amount: stage.total_amount ?? null,
        loaded_amount_base: sumDealAmounts(deals),
        deals,
        currentPage: 1,
        hasMoreDeals: (deals?.length || 0) < (stage.total_count || stage.deals_count || 0),
        loadingMore: false,
        total_count: stage.total_count || stage.deals_count || 0
      }
    });
    saveDealStageShells(activeTypeTab.value, stagesData.value)
    error.value = null;
  } catch (err) {
    const canceled = err?.code === 'ERR_CANCELED'
      || err?.name === 'AbortError'
      || err?.name === 'CanceledError'
      || axios.isCancel?.(err)
    if (!canceled) {
      console.error('Error fetching deals:', err);
      error.value = getApiErrorMessage(err, 'Failed to load deals. Please try again.');
    }
  } finally {
    loading.value = false;
    isFetching.value = false;
    if (abortController.value === requestId) {
      abortController.value = null;
    }
    markKanbanReady();

    if (pendingFetchDeals.value) {
      pendingFetchDeals.value = false
      // Re-run with latest tab/filters after the in-flight request finished. Pass the
      // current filters explicitly — fetchDeals(true) alone means "no filters" and wiped
      // a search that was queued behind the first load (e.g. a dashboard link's filter).
      await fetchDeals(true, { ...runtimeFilters.value })
    }

    const waiters = fetchWaiters.value.splice(0, fetchWaiters.value.length)
    waiters.forEach((resolve) => {
      try { resolve() } catch (_) { /* ignore */ }
    })
  }
}


const setupInfiniteScroll = () => {
  nextTick(() => {
    disconnectInfiniteObservers();

    columns.value.forEach((column) => {
      const sentinel = document.getElementById(`sentinel-${column.stage_id}`);

      if (sentinel && column.hasMoreDeals) {
        const observer = new IntersectionObserver((entries) => {
          if (entries.some((entry) => entry.isIntersecting) && column.hasMoreDeals && !column.loadingMore && !loading.value) {
            loadMoreDealsForColumn(column, false);
          }
        }, {
          threshold: 0.1,
          rootMargin: '0px 0px 100px 0px'
        });

        observer.observe(sentinel);
        infiniteObservers.push(observer);
      }
    });
  });
};

// Columns computed from stagesData
const columns = computed({
  get: () => stagesData.value,
  set: (value) => {
    stagesData.value = value
  }
})

// Desktop board head: totals over every stage, plus won / lost from the stages named so.
const boardSummary = computed(() => {
  let total = 0
  let value = 0
  let won = 0
  let lost = 0
  let hasResult = false
  for (const column of columns.value || []) {
    const count = Number(column?.deals_count) || 0
    total += count
    value += stageAmountForColumn(column)
    const name = String(column?.title || '').toLowerCase()
    if (/\bwon\b/.test(name)) { won += count; hasResult = true }
    else if (/\blost\b/.test(name)) { lost += count; hasResult = true }
  }
  return { total, value, won, lost, hasResult }
})

// Mobile board: one stage at a time (like leads). null = first stage of the current type.
const mobileStageId = ref(null)
// Avatar URLs that failed to load (deleted file etc.) — show the person icon instead.
const brokenDealAvatars = ref({})

const mobileActiveColumn = computed(() => {
  const list = columns.value || []
  return list.find((c) => String(c.stage_id) === String(mobileStageId.value)) || list[0] || null
})

function isActiveMobileStage(column) {
  return !!mobileActiveColumn.value && String(column?.stage_id) === String(mobileActiveColumn.value.stage_id)
}

function isDealColumnVisibleOnMobile(column) {
  if (!kanbanIsMobile.value) return true
  return isActiveMobileStage(column)
}

function selectMobileStage(stageId, event) {
  mobileStageId.value = stageId
  const pill = event?.currentTarget
  if (pill && typeof pill.scrollIntoView === 'function') {
    pill.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' })
  }
  // The newly shown stage may already end inside the screen — fill it right away.
  nextTick(() => {
    if (mobileActiveColumn.value) scheduleSentinelLoad(mobileActiveColumn.value)
  })
}

function dealInitials(name) {
  const parts = String(name || '').trim().split(/\s+/).filter(Boolean)
  if (!parts.length) return '?'
  return parts.slice(0, 2).map((part) => part[0]).join('').toUpperCase()
}

/** Short stamp for the mobile card footer: "2h ago", "Yesterday", "Dec 4". */
function formatDealCardAgo(dateString) {
  if (!dateString) return ''
  const date = new Date(dateString)
  if (Number.isNaN(date.getTime())) return ''
  const minutes = Math.round((Date.now() - date.getTime()) / 60000)
  if (minutes < 1) return 'Just now'
  if (minutes < 60) return `${minutes}m ago`
  const hours = Math.round(minutes / 60)
  if (hours < 24) return `${hours}h ago`
  if (hours < 48) return 'Yesterday'
  const sameYear = date.getFullYear() === new Date().getFullYear()
  return date.toLocaleDateString('en-US', sameYear
    ? { month: 'short', day: 'numeric' }
    : { month: 'short', day: 'numeric', year: 'numeric' })
}

const mobileStageOptions = computed(() => {
  if (!mobileActionSheet.value.deal) return []
  const currentStageId = mobileActionSheet.value.deal.stage_id || mobileActionSheet.value.column?.stage_id
  return columns.value.filter((c) => String(c.stage_id) !== String(currentStageId))
})

// Switch between tabs
async function switchTab(tabId) {
  showCompleteFieldsModal.value = false;
  pendingCompleteFields.value = null;
  pendingStageChange.value = null;
  activeTypeTab.value = tabId;
  mobileStageId.value = null;
  try {
    localStorage.setItem(DEAL_TYPE_KEY, tabId)
  } catch {
    /* ignore */
  }
  window.dispatchEvent(new CustomEvent('kanban-deal-type-change', { detail: tabId }))
  emit('deal-type-change', tabId)
  
  disconnectInfiniteObservers();

  await fetchDeals(true);
}


// Initialize real-time updates with Echo/Pusher
const initializeDealUpdates = () => {
  if (echoListeners.value.length > 0) {
    return
  }

  const user = JSON.parse(localStorage.getItem('user'))
  if (!user || !window.Echo) {
    startPolling()
    return
  }

  stopPolling()

  try {
    const channel = window.Echo.private(`user.${user.id}`)
    
    channel.error((error) => {
      console.error('Echo error:', error)
      startPolling()
    })
    
    channel.listen('.deal.updated', (event) => {
      handleDealUpdate(event)
    })
    
    echoListeners.value.push(channel)
  } catch (error) {
    console.error('Failed to initialize Echo:', error)
    startPolling()
  }
}

const handleDealUpdate = (event) => {
  let dealData = event.deal
  
  // Handle different data structures
  if (dealData?.data) {
    dealData = dealData.data
  }
  
  if (!dealData || !dealData.id) {
    if (!isFetching.value) fetchDeals(true)
    return
  }
  
  switch (event.action_type) {
    case 'created':
      handleNewDeal(dealData)
      break
    case 'updated':
      handleUpdatedDeal(dealData)
      break
    case 'stage_changed':
    case 'revert':
      handleStageChanged(dealData, event.changes)
      break
    case 'deleted':
      handleDeletedDeal(dealData)
      break
  }
  
  showDealNotification(event)
}

const handleNewDeal = (deal) => {
  if (!deal || !deal.id) return;
  const stageId = deal.stage_id || deal.stage?.id;
  if (!stageId) return;
  
  const column = columns.value.find(col => col.stage_id === stageId);
  if (column) {
    const existingIndex = column.deals.findIndex(d => d.id === deal.id);
    if (existingIndex === -1) {
      // ✅ إضافة الديل الجديد في أول القائمة
      column.deals.unshift(deal);
      column.deals_count = column.deals.length;
    } else {
      column.deals[existingIndex] = deal;
    }
  }
};

const handleDeletedDeal = (deal) => {
  const dealId = deal?.id
  
  if (!dealId) return
  
  for (let i = 0; i < columns.value.length; i++) {
    const column = columns.value[i]
    if (column.deals) {
      const index = column.deals.findIndex(d => d.id === dealId)
      if (index !== -1) {
        column.deals.splice(index, 1)
        column.deals_count = column.deals.length
        break
      }
    }
  }
  refreshDealListView()
}

const handleDealUpdatedFromModal = (updatedDeal) => {
  if (updatedDeal?.id) {
    handleUpdatedDeal(updatedDeal)
    if (selectedDeal.value?.id === updatedDeal.id) {
      selectedDeal.value = {
        ...selectedDeal.value,
        ...updatedDeal,
        stageId: updatedDeal.stage_id ?? updatedDeal.stage?.id ?? selectedDeal.value.stageId,
        deal_type: updatedDeal.deal_type ?? selectedDeal.value.deal_type
      }
    }
    refreshDealListView()
  }
}

const handleUpdatedDeal = (deal) => {
  if (!deal || !deal.id) return
  
  const stageId = deal.stage_id || deal.stage?.id
  
  if (!stageId) {
    if (columns.value.length > 0) {
      const firstStageId = columns.value[0].stage_id
      const dealWithStage = { ...deal, stage_id: firstStageId }
      handleUpdatedDeal(dealWithStage)
    }
    return
  }
  
  let dealFound = false
    
  // Find and update existing deal
  for (let i = 0; i < columns.value.length; i++) {
    const column = columns.value[i]
    if (column.deals) {
      const index = column.deals.findIndex(d => d.id === deal.id)
      if (index !== -1) {
        dealFound = true
        
        if (column.stage_id !== stageId) {
          // Deal moved to different stage
          column.deals.splice(index, 1)
          
          const newColumnIndex = columns.value.findIndex(c => c.stage_id === stageId)
          if (newColumnIndex !== -1) {
            if (!columns.value[newColumnIndex].deals) {
              columns.value[newColumnIndex].deals = []
            }
            
            const existingInNew = columns.value[newColumnIndex].deals.findIndex(d => d.id === deal.id)
            if (existingInNew === -1) {
              columns.value[newColumnIndex].deals.unshift(deal)
            } else {
              columns.value[newColumnIndex].deals[existingInNew] = deal
            }
            columns.value[newColumnIndex].deals_count = columns.value[newColumnIndex].deals.length
          }
        } else {
          column.deals[index] =  { ...deal }
        }
        column.deals_count = column.deals.length
        break
      }
    }
  }
  
  // If not found, add to appropriate column
  if (!dealFound) {
    const columnIndex = columns.value.findIndex(col => col.stage_id === stageId)
    if (columnIndex !== -1) {
      if (!columns.value[columnIndex].deals) {
        columns.value[columnIndex].deals = []
      }
      
      const existingIndex = columns.value[columnIndex].deals.findIndex(d => d.id === deal.id)
      if (existingIndex === -1) {
        columns.value[columnIndex].deals.unshift(deal)
      } else {
        columns.value[columnIndex].deals[existingIndex] = deal
      }
      columns.value[columnIndex].deals_count = columns.value[columnIndex].deals.length
    }
  }
}

const handleStageChanged = (deal, changes) => {
  const dealId = deal?.id
  const dealStageId = deal?.stage_id
  
  if (!dealId || !dealStageId) return
  
  for (let i = 0; i < columns.value.length; i++) {
    const column = columns.value[i]
    if (column.deals) {
      const index = column.deals.findIndex(d => d && d.id === dealId)
      if (index !== -1) {
        if (column.stage_id !== dealStageId) {
          column.deals.splice(index, 1)
          column.deals_count = column.deals.length
          
          const newColumnIndex = columns.value.findIndex(c => c.stage_id === dealStageId)
          if (newColumnIndex !== -1) {
            if (!columns.value[newColumnIndex].deals) {
              columns.value[newColumnIndex].deals = []
            }
            
            // ✅ إضافة الديل في أول القائمة مش آخرها
            columns.value[newColumnIndex].deals.unshift({ ...deal })
            columns.value[newColumnIndex].deals_count = columns.value[newColumnIndex].deals.length
          }
        }
        break
      }
    }
  }
}
// أضف هذه الدالة في DealsKanban.vue
async function fetchDealDetails(dealId) {
  try {
    const response = await axios.get(`/deals/${dealId}`)
    return response.data?.data || response.data
  } catch (error) {
    console.error('Error fetching deal details:', error)
    return null
  }
}

const ensureCrmToastStyles = () => {
  if (document.getElementById('crm-toast-styles')) return
  const style = document.createElement('style')
  style.id = 'crm-toast-styles'
  style.textContent = `
    .crm-toast-popup {
      padding: 0 !important;
      border-radius: 16px !important;
      overflow: hidden;
      background: #ffffff !important;
      border: 1px solid rgba(15, 23, 42, 0.06);
      box-shadow: 0 18px 40px -12px rgba(15, 23, 42, 0.28), 0 6px 14px -6px rgba(15, 23, 42, 0.16) !important;
    }
    .crm-toast {
      display: flex;
      align-items: center;
      gap: 13px;
      padding: 14px 14px 14px 16px;
      position: relative;
      min-width: 308px;
    }
    .crm-toast__close {
      position: absolute;
      top: 8px; right: 8px;
      width: 22px; height: 22px;
      display: flex; align-items: center; justify-content: center;
      padding: 0; margin: 0;
      border: none; border-radius: 7px;
      background: transparent; color: #94a3b8;
      cursor: pointer;
      transition: background .15s ease, color .15s ease, transform .15s ease;
    }
    .crm-toast__close:hover { background: rgba(15,23,42,.08); color: #334155; transform: rotate(90deg); }
    .crm-toast__close svg { width: 13px; height: 13px; stroke: currentColor; stroke-width: 2.4; fill: none; stroke-linecap: round; }
    .crm-toast::before {
      content: '';
      position: absolute;
      left: 0; top: 0; bottom: 0;
      width: 4px;
      background: var(--crm-accent, #3b82f6);
    }
    .crm-toast__icon {
      flex: 0 0 auto;
      width: 44px; height: 44px;
      border-radius: 13px;
      display: flex; align-items: center; justify-content: center;
      position: relative;
      color: #fff; line-height: 1;
      background: var(--crm-grad, linear-gradient(135deg,#3b82f6,#2563eb));
      animation: crmToastPop .45s cubic-bezier(.18,.89,.32,1.28), crmHalo 2.6s ease-out .45s infinite;
    }
    .crm-toast__icon::after {
      content: '';
      position: absolute; inset: 0;
      border-radius: inherit;
      background: linear-gradient(180deg, rgba(255,255,255,.4), rgba(255,255,255,0) 55%);
      pointer-events: none;
    }
    .crm-toast__icon svg {
      width: 23px; height: 23px;
      stroke: #fff; fill: none;
      stroke-width: 2; stroke-linecap: round; stroke-linejoin: round;
      filter: drop-shadow(0 1px 1.5px rgba(0,0,0,.22));
      animation: crmIconPop .6s cubic-bezier(.18,.89,.32,1.4) .08s both;
    }
    .crm-toast__body {
      display: flex; flex-direction: column; gap: 3px;
      text-align: left; min-width: 0;
    }
    .crm-toast__title {
      font-size: 14px; font-weight: 700; color: #0f172a;
      line-height: 1.25; letter-spacing: -0.01em;
    }
    .crm-toast__title b { color: var(--crm-accent, #3b82f6); }
    .crm-toast__sub {
      font-size: 12.5px; color: #64748b; line-height: 1.35;
      white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
      max-width: 240px;
    }
    .crm-toast__chip {
      display: inline-block;
      font-size: 11px; font-weight: 600;
      padding: 1px 7px; border-radius: 999px;
      background: var(--crm-soft, rgba(59,130,246,0.12));
      color: var(--crm-accent, #3b82f6);
      margin-left: 4px; vertical-align: middle;
    }
    .crm-toast-progress { background: var(--crm-accent, #3b82f6) !important; height: 3px !important; }
    @keyframes crmToastPop {
      0% { transform: scale(.3) rotate(-8deg); opacity: 0; }
      100% { transform: scale(1) rotate(0); opacity: 1; }
    }
    @keyframes crmIconPop {
      0% { transform: scale(0) rotate(-35deg); opacity: 0; }
      60% { transform: scale(1.18) rotate(9deg); }
      100% { transform: scale(1) rotate(0); opacity: 1; }
    }
    @keyframes crmHalo {
      0% { box-shadow: 0 8px 18px -6px var(--crm-accent,#3b82f6), 0 0 0 0 var(--crm-ring,rgba(59,130,246,.45)); }
      70%, 100% { box-shadow: 0 8px 18px -6px var(--crm-accent,#3b82f6), 0 0 0 12px rgba(0,0,0,0); }
    }
    @media (prefers-color-scheme: dark) {
      .crm-toast-popup { background: #1e293b !important; border-color: rgba(255,255,255,0.06); }
      .crm-toast__title { color: #f1f5f9; }
      .crm-toast__sub { color: #94a3b8; }
      .crm-toast__close:hover { background: rgba(255,255,255,.1); color: #e2e8f0; }
    }
  `
  document.head.appendChild(style)
}

const showDealNotification = (event) => {
  // No live deal pop-ups for super_admin / admin / branch_admin (they see every deal —
  // they'd never stop). The board still updates; same rule as lead pop-ups (main.js).
  try {
    const roles = JSON.parse(localStorage.getItem('user') || '{}')?.roles || []
    if (roles.includes('super_admin') || roles.includes('admin') || roles.includes('branch_admin')) return
  } catch {
    /* ignore */
  }
  ensureCrmToastStyles()

  const dealData = event.deal?.data || event.deal
  const dealName = dealData?.deal_name || dealData?.deal_number || 'Unknown Deal'
  const dealNumber = dealData?.deal_number ? `#${dealData.deal_number}` : ''
  const userName = event.user_name || 'Someone'

  const svg = {
    created:       `<svg viewBox="0 0 24 24"><path d="M12 3l1.9 4.6L18.5 9.5 13.9 11.4 12 16l-1.9-4.6L5.5 9.5 10.1 7.6z"/><path d="M19 13.5l.8 2 2 .8-2 .8-.8 2-.8-2-2-.8 2-.8z"/></svg>`,
    updated:       `<svg viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>`,
    stage_changed: `<svg viewBox="0 0 24 24"><path d="M8 3 4 7l4 4"/><path d="M4 7h16"/><path d="m16 21 4-4-4-4"/><path d="M20 17H4"/></svg>`,
    revert:        `<svg viewBox="0 0 24 24"><path d="M3 7v6h6"/><path d="M3.5 13a9 9 0 1 0 2.1-9.4L3 7"/></svg>`,
    deleted:       `<svg viewBox="0 0 24 24"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M10 11v6M14 11v6"/></svg>`,
    default:       `<svg viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="m7 15 3-4 3 3 4-6"/></svg>`,
  }
  const themes = {
    created:       { grad: 'linear-gradient(135deg,#34d399,#059669)', accent: '#10b981', soft: 'rgba(16,185,129,.12)', ring: 'rgba(16,185,129,.45)', icon: svg.created,       headline: `New Deal` },
    updated:       { grad: 'linear-gradient(135deg,#60a5fa,#2563eb)', accent: '#3b82f6', soft: 'rgba(59,130,246,.12)', ring: 'rgba(59,130,246,.45)', icon: svg.updated,       headline: ` updated` },
    stage_changed: { grad: 'linear-gradient(135deg,#a78bfa,#7c3aed)', accent: '#8b5cf6', soft: 'rgba(139,92,246,.13)', ring: 'rgba(139,92,246,.45)', icon: svg.stage_changed, headline: ` moved` },
    revert:        { grad: 'linear-gradient(135deg,#fbbf24,#d97706)', accent: '#f59e0b', soft: 'rgba(245,158,11,.14)', ring: 'rgba(245,158,11,.5)',  icon: svg.revert,        headline: ` reverted` },
    deleted:       { grad: 'linear-gradient(135deg,#f87171,#dc2626)', accent: '#ef4444', soft: 'rgba(239,68,68,.12)',  ring: 'rgba(239,68,68,.45)',  icon: svg.deleted,       headline: ` deleted` },
  }
  const t = themes[event.action_type] || { grad: 'linear-gradient(135deg,#94a3b8,#475569)', accent: '#64748b', soft: 'rgba(100,116,139,.13)', ring: 'rgba(100,116,139,.45)', icon: svg.default, headline: `Deal updated` }

  const subtitle = `${dealName}${dealNumber ? ` <span class="crm-toast__chip">${dealNumber}</span>` : ''}`

  Swal.fire({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 4000,
    timerProgressBar: true,
    customClass: {
      popup: 'crm-toast-popup',
      timerProgressBar: 'crm-toast-progress'
    },
    html: `
      <div class="crm-toast">
        <div class="crm-toast__icon">${t.icon}</div>
        <div class="crm-toast__body">
          <div class="crm-toast__title">${t.headline}</div>
          <div class="crm-toast__sub">${subtitle}</div>
        </div>
        <button type="button" class="crm-toast__close" aria-label="Dismiss">
          <svg viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
      </div>
    `,
    didOpen: (toast) => {
      toast.style.setProperty('--crm-accent', t.accent)
      toast.style.setProperty('--crm-grad', t.grad)
      toast.style.setProperty('--crm-soft', t.soft)
      toast.style.setProperty('--crm-ring', t.ring)
      toast.addEventListener('mouseenter', Swal.stopTimer)
      toast.addEventListener('mouseleave', Swal.resumeTimer)
      toast.querySelector('.crm-toast__close')?.addEventListener('click', () => Swal.close())
    }
  })
}

const stopPolling = () => {
  if (pollingInterval.value) {
    clearInterval(pollingInterval.value)
    pollingInterval.value = null
  }
}

const startPolling = () => {
  if (pollingInterval.value) return
  
  // Fallback only (live push unavailable). Hidden tabs skip — no one is looking.
  pollingInterval.value = setInterval(() => {
    if (document.visibilityState === 'hidden') return
    if (!isFetching.value) {
      fetchDeals(false)
    }
  }, 15000)
}

const cleanup = () => {
  if (abortController.value) {
    abortController.value.abort()
    abortController.value = null
  }
  
  if (fetchDebounceTimer.value) {
    clearTimeout(fetchDebounceTimer.value)
    fetchDebounceTimer.value = null
  }
  
  echoListeners.value.forEach((channel) => {
    if (channel) {
      try {
        channel.stopListening('.deal.updated')
      } catch (error) {
        // Silently handle errors
      }
    }
  })
  echoListeners.value = []

  stopPolling()
}

// Stage editing functions
async function startEditingStage(column) {
  editingStageId.value = column.stage_id
  editingStageTitle.value = column.title
  await nextTick()
  if (stageTitleInput.value) {
    stageTitleInput.value.focus()
    stageTitleInput.value.select()
  }
}

function cancelEditingStage() {
  editingStageId.value = null
  editingStageTitle.value = ''
}

async function saveStageName(column) {
  const newTitle = editingStageTitle.value.trim()
  
  if (!newTitle || newTitle === column.title) {
    cancelEditingStage()
    return
  }
  
  try {
              const orderValue = column.order !== undefined && column.order !== null ? column.order : 0

    await axios.put(`/stages/${column.stage_id}`, {
      name: newTitle,
      order:orderValue
    })
    
    column.title = newTitle
    
    window.dispatchEvent(new CustomEvent('stage-updated', {
      detail: { stageId: column.stage_id, newName: newTitle }
    }))
    
    showNotification('Stage name updated successfully', 'success')
    cancelEditingStage()
  } catch (error) {
    console.error('Error updating stage:', error)
    showNotification('Failed to update stage name', 'error')
    editingStageTitle.value = column.title
  }
}

function editStage(column) {
  stageForm.value = {
    id: column.stage_id,  
    name: column.title,
    color: column.dotColor || column.color
  }
  
  isEditingStage.value = true
  showStageModal.value = true
}

function closeStageModal() {
  showStageModal.value = false
  isEditingStage.value = false
  stageForm.value = { 
    id: null, 
    name: '', 
    color: null 
  }
}

async function saveStage() {
  if (!stageForm.value.name.trim()) {
    showNotification('Stage name is required', 'warning')
    return
  }

  if (!stageForm.value.id) {
    showNotification('Stage ID is missing', 'error')
    return
  }

  try {
    const response = await axios.put(`/stages/${stageForm.value.id}`, {
      name: stageForm.value.name,
      color: stageForm.value.color
    })

    const column = columns.value.find(c => c.stage_id === stageForm.value.id)
    if (column) {
      const stageStyle = resolveDealStageStyle(activeTypeTab.value, {
        order: column.order,
        name: stageForm.value.name,
      })
      column.title = stageForm.value.name
      column.dotColor = stageStyle.dotColor
      column.color = stageStyle.dotColor
      column.headerBg = stageStyle.gradient
      column.headerGradient = stageStyle.gradient
    }

    showNotification('Stage updated successfully', 'success')
    closeStageModal()
    
    // ✅ Force refresh للـ columns
    stagesData.value = [...stagesData.value]
    
  } catch (error) {
    console.error('Error saving stage:', error)
    const errorMessage = error.response?.data?.message || error.message || 'Failed to update stage'
    showNotification(errorMessage, 'error')
  }
}

// Drag and drop handlers

async function onDealDragChange(evt, targetColumn) {
  if (showCompleteFieldsModal.value || pendingStageChange.value) {
    const deal = evt.added?.element
    if (deal) {
      revertDealDrag(deal, targetColumn, deal.stage_id)
    }
    return
  }

  const added = evt.added
  if (!added?.element) return

  const deal = added.element
  const newStageId = targetColumn.stage_id
  const oldStageId = deal.stage_id

  if (oldStageId === newStageId) return

  const originalDeal = { ...deal }
  const sourceColumn = columns.value.find(c => c.stage_id === oldStageId)




  // Always load the deal fresh: the card/open-modal copy can miss a property added since,
  // and the stage form saves the whole property list (a stale list deleted that property).
  const fullDealData = (await fetchDealDetails(deal.id)) || (deal?.properties ? deal : null)
  if (!fullDealData) {
    revertDealDrag(deal, targetColumn, oldStageId)
    showNotification('Failed to load deal details', 'error')
    return
  }

  try {
    const res = await checkStageRequirements({
      dealId: deal.id,
      targetStageId: newStageId,
      dealType: fullDealData?.deal_type || deal.deal_type || activeTypeTab.value,
       dealData: fullDealData
    })

    const valid = res.valid
    const missingFields = res.missingFields || []

    // ❌ case 1: missing fields
    if (!valid && missingFields.length > 0) {
      // تراجع فوري في UI قبل فتح المودال
      revertDealDrag(deal, targetColumn, oldStageId)

      pendingCompleteFields.value = {
        dealId: deal.id,
        targetStageId: newStageId,
        targetStageName: targetColumn.title,
        targetStageOrder: targetColumn.order,
        originalStageId: oldStageId,
        dealData: {
          ...originalDeal,
          ...fullDealData,
          stage: fullDealData?.stage ?? originalDeal.stage ?? null,
        },
        missingFields,
        missingFieldsGrouped: res.missingFieldsGrouped,
        requiredFields: res.requiredFields,
        missingFieldsGroupedByStage: res.missingFieldsGroupedByStage,
        groupedMissing: res.groupedMissing,
        canProceedWithoutFields: false,
      }

      showCompleteFieldsModal.value = true
      return
    }

    // ❌ case 2: reason required
    const reasonRequired = Boolean(
      targetColumn?.reason_required ||
      targetColumn?.requires_reason ||
      targetColumn?.require_reason
    )

    if (reasonRequired) {
      // تراجع فوري في UI قبل فتح المودال
      revertDealDrag(deal, targetColumn, oldStageId)

      pendingStageChange.value = {
        dealId: deal.id,
        targetStageId: newStageId,
        targetStageName: targetColumn.title,
        targetStageOrder: targetColumn.order,
        originalStageId: oldStageId,
        originalStageName:
          columns.value.find(c => c.stage_id === oldStageId)?.title || 'Previous Stage',
        dealData: originalDeal,
      }
      return
    }

    // ✅ case 3: allowed move - لا نحتاج لحفظ الحالة هنا
    await moveDealDirectly(deal, newStageId, targetColumn, oldStageId)

  } catch (err) {
    console.error('Stage check error', err)
    revertDealDrag(deal, targetColumn, oldStageId)
    showNotification(
      err.response?.data?.message || 'Failed to validate stage change',
      'error'
    )
  }
}
async function moveDealDirectly(deal, newStageId, targetColumn, oldStageId) {
  try {
    const sourceColumn = columns.value.find(c => c.stage_id === oldStageId)

    if (sourceColumn) {
      sourceColumn.deals = sourceColumn.deals.filter(d => d.id !== deal.id)
      sourceColumn.deals_count = sourceColumn.deals.length
    }

    const updatedDeal = {
      ...deal,
      stage_id: newStageId
    }

    const existingIndex = targetColumn.deals.findIndex(d => d.id === deal.id)
    if (existingIndex !== -1) {
      targetColumn.deals[existingIndex] = { ...updatedDeal }
    } else {
      // ✅ إضافة الديل في أول القائمة
      targetColumn.deals.unshift({ ...updatedDeal })
    }
    targetColumn.deals_count = targetColumn.deals.length

    await changeStage({ dealId: deal.id, stageId: newStageId })

    showNotification('Deal moved successfully', 'success')

  } catch (error) {
    revertDealDrag(deal, targetColumn, oldStageId)
    showNotification('Failed to move deal', 'error')
  }
}
function findColumnByStageId(stageId) {
  return columns.value.find(c => String(c.stage_id) === String(stageId))
}

function revertDealDrag(deal, targetColumn, originalStageId) {
  const safeTargetColumn = targetColumn || findColumnByStageId(deal?.stage_id)
  const sourceColumn = findColumnByStageId(originalStageId)

  if (safeTargetColumn?.deals) {
    safeTargetColumn.deals = safeTargetColumn.deals.filter(d => d.id !== deal.id)
    safeTargetColumn.deals_count = safeTargetColumn.deals.length
  }

  if (sourceColumn?.deals) {
    const existing = sourceColumn.deals.find(d => d.id === deal.id)
    if (!existing) {
      // ✅ إضافة في الأول عند الرجوع
      sourceColumn.deals.unshift({ ...deal, stage_id: originalStageId })
      sourceColumn.deals_count = sourceColumn.deals.length
    }
  }
}

async function moveDealWithStageChange(deal, newStageId) {
  try {
    await axios.post(`/deals/${deal.id}/change-stage`, {
      stage_id: newStageId
    })
    emit('deal-moved', { deal, newStageId })
    // Real-time updates will handle UI
  } catch (error) {
    if (!isFetching.value) {
      await fetchDeals(true)
    }
    showNotification('Failed to move deal', 'error')
  }
}

// متغير لتخزين حالة السحب المؤقتة
const tempDragState = ref({
  isActive: false,
  sourceColumn: null,
  targetColumn: null,
  draggedDeal: null,
  originalIndex: -1
})

// دالة لحفظ حالة السحب قبل المودال
function saveDragStateBeforeModal(sourceColumn, targetColumn, draggedDeal) {
  tempDragState.value = {
    isActive: true,
    sourceColumn: sourceColumn,
    targetColumn: targetColumn,
    draggedDeal: { ...draggedDeal }, // نسخة عميقة
    originalIndex: sourceColumn?.deals.findIndex(d => d.id === draggedDeal.id) || -1
  }
}

// دالة لاستعادة الكارد عند الإلغاء
function restoreDealFromDragState() {
  if (!tempDragState.value.isActive) return false
  
  const { sourceColumn, targetColumn, draggedDeal, originalIndex } = tempDragState.value
  
  // 1. إزالة الكارد من العمود الهدف (إذا كان موجوداً)
  if (targetColumn) {
    const existingIndex = targetColumn.deals.findIndex(d => d.id === draggedDeal.id)
    if (existingIndex !== -1) {
      targetColumn.deals.splice(existingIndex, 1)
      targetColumn.deals_count = targetColumn.deals.length
    }
  }
  
  // 2. إعادة الكارد إلى العمود المصدر في مكانه الأصلي
  if (sourceColumn) {
    // تأكد من عدم وجوده مسبقاً
    const alreadyExists = sourceColumn.deals.find(d => d.id === draggedDeal.id)
    if (!alreadyExists) {
      if (originalIndex >= 0 && originalIndex <= sourceColumn.deals.length) {
        sourceColumn.deals.splice(originalIndex, 0, draggedDeal)
      } else {
        sourceColumn.deals.push(draggedDeal)
      }
      sourceColumn.deals_count = sourceColumn.deals.length
    }
  }
  
  // 3. تنظيف الحالة
  tempDragState.value.isActive = false
  
  return true
}

// استبدل دالة clearPendingCompleteFields الحالية بهذه
async function clearPendingCompleteFields() {
  const pending = pendingCompleteFields.value
  
  if (pending && pending.dealData && pending.originalStageId && pending.targetStageId) {
    const sourceColumn = findColumnByStageId(pending.originalStageId)
    const targetColumn = findColumnByStageId(pending.targetStageId)
    
    if (sourceColumn && targetColumn) {
      targetColumn.deals = targetColumn.deals.filter(d => d.id !== pending.dealData.id)
      targetColumn.deals_count = targetColumn.deals.length
      
      if (!sourceColumn.deals.find(d => d.id === pending.dealData.id)) {
        sourceColumn.deals.push(pending.dealData)
        sourceColumn.deals_count = sourceColumn.deals.length
      }
    }
  }
  
  showCompleteFieldsModal.value = false
  pendingCompleteFields.value = null

  // Final guard: resync board from backend so card never stays hidden/stuck.
  // This keeps UI consistent even if drag state became out-of-sync.
  if (pending) {
    await fetchDeals(true)
  }
}

function closePendingCompleteFieldsAfterSuccess() {
  // On successful save/stage-change we should only close the modal state,
  // without running cancel/revert logic.
  showCompleteFieldsModal.value = false
  pendingCompleteFields.value = null
}

// استبدل دالة clearPendingStageChange الحالية بهذه
async function clearPendingStageChange() {
  const pending = pendingStageChange.value
  
  if (pending && pending.dealData && pending.originalStageId && pending.targetStageId) {
    const sourceColumn = findColumnByStageId(pending.originalStageId)
    const targetColumn = findColumnByStageId(pending.targetStageId)
    if (sourceColumn && targetColumn) {
      targetColumn.deals = targetColumn.deals.filter(d => d.id !== pending.dealData.id)
      targetColumn.deals_count = targetColumn.deals.length
      if (!sourceColumn.deals.find(d => d.id === pending.dealData.id)) {
        sourceColumn.deals.push({ ...pending.dealData, stage_id: pending.originalStageId })
        sourceColumn.deals_count = sourceColumn.deals.length
      }
    }
  }
  
  pendingStageChange.value = null
  showStageChangeModal.value = false

  // Final guard: resync board from backend after cancel/close.
  if (pending) {
    await fetchDeals(true)
  }
}
/// في DealsKanban.vue
// ✅ الطريقة الصحيحة - في DealsKanban.vue
async function handleCompleteFieldsSave({ payload, documents, stage_id }) {
  const pending = pendingCompleteFields.value
  if (!pending || !pending.dealId) return

  const dealId = pending.dealId
  const targetStageId = stage_id || pending.targetStageId

  try {
    const response = await updateAndChangeStage({
      dealId,
      payload,
      documents,
      stageId: targetStageId,
    })

    showNotification('Deal updated and stage changed successfully', 'success')
    closePendingCompleteFieldsAfterSuccess()
    
    // 7. تحديث الـ UI
    await fetchDeals(true)

  } catch (err) {
    console.error('Error in handleCompleteFieldsSave:', err)
    console.error('Error response:', err.response?.data)
    
    const normalizedMissing = normalizeMissingFromError(err)
    if (normalizedMissing) {
      pendingCompleteFields.value = {
        ...pending,
        missingFields: normalizedMissing.missingFields,
        missingFieldsGrouped: normalizedMissing.missingFieldsGrouped,
        missingFieldsGroupedByStage: normalizedMissing.missingFieldsGroupedByStage,
        groupedMissing: normalizedMissing.groupedMissing,
        requiredFields:normalizedMissing.requiredFields
      }
      showCompleteFieldsModal.value = true
      return
    }
    
    showNotification(err.response?.data?.message || 'Failed to update deal', 'error')
    return
  }
}
function openDealById(dealId) {
  const deal = pendingCompleteFields.value?.dealData || columns.value.flatMap(c => c.deals || []).find(d => d.id === dealId)
  if (deal) {
    selectedDeal.value = {
      ...deal,
      stageTitle: columns.value.find(c => c.stage_id === deal.stage_id)?.title,
      stageId: deal.stage_id,
      deal_type: activeTypeTab.value
    }
    // Normal card/open flow should never auto-enter edit mode.
    autoEditSection.value = null
    showViewDealModal.value = true
  }
  clearPendingCompleteFields()
}

async function handleStageChangeWithReason({ dealId, targetStageId, reason }) {
  try {
    const pending = pendingStageChange.value
    const deal = pending?.dealData
    if (!deal) return

    await changeStage({ dealId, stageId: targetStageId, reason })
    moveDealBetweenColumns(deal, pending.originalStageId, targetStageId)
    
    showNotification('Deal moved successfully', 'success')
    pendingStageChange.value = null
  } catch (error) {
    showNotification(error.response?.data?.message || 'Failed to move deal', 'error')
    throw error
  }
}

function moveDealBetweenColumns(deal, fromStageId, toStageId) {
  const fromColumn = columns.value.find(c => c.stage_id === fromStageId)
  const toColumn = columns.value.find(c => c.stage_id === toStageId)
  if (!toColumn) return

  if (fromColumn) {
    fromColumn.deals = fromColumn.deals.filter(d => d.id !== deal.id)
    fromColumn.deals_count = fromColumn.deals.length
  }

  const movedDeal = { ...deal, stage_id: toStageId }
  if (!toColumn.deals.find(d => d.id === deal.id)) {
    // ✅ إضافة الديل في أول القائمة مش آخرها
    toColumn.deals.unshift(movedDeal)
    toColumn.deals_count = toColumn.deals.length
  }
}

function normalizeStageName(value) {
  return String(value || '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim()
}

async function handleStageChangeFromModal({ dealId, originalStageId, targetStageId, targetStageName,targetStageOrder, dealData }) {
  if (!dealId || targetStageId == null) return
  if (String(originalStageId) === String(targetStageId)) return
  // Always load the deal fresh (same as onDealDragChange): a property added in the open modal may be
  // missing from dealData, and the stage form saves the whole property list.
  const fullDealData = (await fetchDealDetails(dealId)) || (dealData?.properties ? dealData : null)
  if (!fullDealData) {
    showNotification('Failed to load deal details', 'error')
    return
  }
  const targetColumn =
    columns.value.find((c) => String(c.stage_id) === String(targetStageId)) ||
    columns.value.find((c) => normalizeStageName(c.title) === normalizeStageName(targetStageName))

  if (!targetColumn) {
    showNotification('Target stage was not found in Kanban columns', 'error')
    return
  }

  try {
    const normalized = await checkStageRequirements({
      dealId,
      targetStageId: targetColumn.stage_id,
      dealType: fullDealData?.deal_type || dealData?.deal_type || activeTypeTab.value,
    })

    const valid = normalized.valid
    const missingFields = normalized.missingFields || []

    if (valid || missingFields.length === 0) {
      const reasonRequired = Boolean(
        targetColumn?.reason_required || targetColumn?.requires_reason || targetColumn?.require_reason,
      )

      if (reasonRequired) {
        pendingStageChange.value = {
          dealId,
          targetStageId: targetColumn.stage_id,
          targetStageName: targetColumn.title,
          targetStageOrder: targetColumn.order,
          originalStageId,
          originalStageName: columns.value.find((c) => String(c.stage_id) === String(originalStageId))?.title || 'Previous Stage',
           dealData: fullDealData 
        }
        return
      }

      await changeStage({ dealId, stageId: targetColumn.stage_id })
      moveDealBetweenColumns(dealData || selectedDeal.value || { id: dealId }, originalStageId, targetColumn.stage_id)
      selectedDeal.value = {
        ...(selectedDeal.value || {}),
        stage_id: targetColumn.stage_id,
        stageId: targetColumn.stage_id,
        stageTitle: targetColumn.title,
      }
      showNotification('Deal moved successfully', 'success')
      return
    }

    pendingCompleteFields.value = {
      dealId,
      targetStageId: targetColumn.stage_id,
      targetStageName: targetColumn.title,
      targetStageOrder: targetColumn.order,
      originalStageId,
      dealData: {
        ...(dealData || selectedDeal.value || {}),
        ...fullDealData,
        stage: fullDealData?.stage ?? (dealData || selectedDeal.value)?.stage ?? null,
      },
      missingFields,
      missingFieldsGrouped: normalized.missingFieldsGrouped,
      missingFieldsGroupedByStage: normalized.missingFieldsGroupedByStage,
      requiredFields:normalized.requiredFields,
      groupedMissing: normalized.groupedMissing,
      canProceedWithoutFields: valid,
    }
    showCompleteFieldsModal.value = true
  } catch (err) {
    console.error('Modal stage validation error', err)
    showNotification(err.response?.data?.message || 'Failed to validate stage change', 'error')
  }
}

function resetMobilePressState() {
  if (mobilePressState.value.timer) {
    clearTimeout(mobilePressState.value.timer)
    mobilePressState.value.timer = null
  }
  mobilePressState.value.isPressing = false
  mobilePressState.value.isLongPress = false
  mobilePressState.value.dealId = null
  mobilePressState.value.deal = null
  mobilePressState.value.column = null
}

function openMobileActionSheet(deal, column) {
  mobileActionSheet.value = {
    visible: true,
    mode: null,
    deal,
    column,
  }
}

function closeMobileActionSheet() {
  mobileActionSheet.value = {
    visible: false,
    mode: null,
    deal: null,
    column: null,
  }
}

async function ensureMobileResponsibleOptions(search = '', force = false) {
  const term = String(search || '').trim()
  if (!force && !term && mobileResponsibleOptions.value.length > 0) return
  mobileResponsibleLoading.value = true
  try {
    const params = { limit: 30 }
    if (term) params.search = term
    const response = await axios.get('/available-responsible-persons', { params })
    const data = response?.data?.data || response?.data || []
    mobileResponsibleOptions.value = Array.isArray(data) ? data : []
  } catch (error) {
    console.error('Failed to load responsible persons', error)
    showNotification('Failed to load responsible persons', 'error')
  } finally {
    mobileResponsibleLoading.value = false
  }
}

watch(mobileResponsibleQuery, (value) => {
  clearTimeout(mobileResponsibleTimer)
  mobileResponsibleTimer = setTimeout(() => {
    ensureMobileResponsibleOptions(value, true)
  }, 300)
})

function onDealTouchStart(event, deal, column) {
  if (!kanbanIsMobile.value) return
  if (mobileActionSheet.value.visible) return
  const touch = event.touches?.[0]
  if (!touch) return

  resetMobilePressState()
  mobilePressState.value.isPressing = true
  mobilePressState.value.dealId = deal.id
  mobilePressState.value.deal = deal
  mobilePressState.value.column = column
  mobilePressState.value.startX = touch.clientX
  mobilePressState.value.startY = touch.clientY
  mobilePressState.value.timer = setTimeout(async () => {
    mobilePressState.value.isLongPress = true
    mobilePressState.value.isPressing = false
    suppressTapUntil.value = Date.now() + 500
    openMobileActionSheet(deal, column)
    await ensureMobileResponsibleOptions()
  }, LONG_PRESS_MS)
}

function onDealTouchMove(event) {
  if (!kanbanIsMobile.value || !mobilePressState.value.isPressing) return
  const touch = event.touches?.[0]
  if (!touch) return
  const dx = Math.abs(touch.clientX - mobilePressState.value.startX)
  const dy = Math.abs(touch.clientY - mobilePressState.value.startY)
  if (dx > TOUCH_MOVE_THRESHOLD || dy > TOUCH_MOVE_THRESHOLD) {
    resetMobilePressState()
  }
}

function onDealTouchEnd() {
  if (!kanbanIsMobile.value) return
  if (mobilePressState.value.timer) {
    clearTimeout(mobilePressState.value.timer)
    mobilePressState.value.timer = null
  }
  mobilePressState.value.isPressing = false
}

function onDealTouchCancel() {
  if (!kanbanIsMobile.value) return
  resetMobilePressState()
}

function onDealCardTap(deal, column) {
  if (!kanbanIsMobile.value) {
    viewDeal(deal, column)
    return
  }
  if (mobileActionSheet.value.visible) return
  if (Date.now() < suppressTapUntil.value) return
  viewDeal(deal, column)
}

async function assignDealFromMobileSheet(responsiblePersonId) {
  const deal = mobileActionSheet.value.deal
  const column = mobileActionSheet.value.column
  if (!deal?.id) return
  const stageId = deal.stage_id || column?.stage_id
  if (!stageId) return

  try {
    const res = await updateAndChangeStage({
      dealId: deal.id,
      payload: { responsible_person_id: responsiblePersonId },
      documents: [],
      stageId,
    })
    const updatedDeal = res?.data?.data ?? res?.data ?? { ...deal, responsible_person_id: responsiblePersonId }
    const selectedResponsible = mobileResponsibleOptions.value.find((p) => String(p.id) === String(responsiblePersonId))
    if (selectedResponsible) {
      updatedDeal.responsible_person = {
        id: selectedResponsible.id,
        name: selectedResponsible.name,
        avatar: selectedResponsible.avatar || selectedResponsible.profile_image || null,
      }
    }
    handleUpdatedDeal(updatedDeal)
    closeMobileActionSheet()
    showNotification('Responsible person updated successfully', 'success')
  } catch (error) {
    console.error('Assign from mobile sheet failed', error)
    showNotification(error?.response?.data?.message || 'Failed to assign deal', 'error')
  }
}

async function moveDealFromMobileSheet(stage) {
  const deal = mobileActionSheet.value.deal
  const column = mobileActionSheet.value.column
  if (!deal?.id || !stage?.stage_id) return

  closeMobileActionSheet()
  await handleStageChangeFromModal({
    dealId: deal.id,
    originalStageId: deal.stage_id || column?.stage_id,
    targetStageId: stage.stage_id,
    targetStageName: stage.title,
    dealData: { ...deal },
  })
}

// View deal
function viewDeal(deal, column) {
  selectedDeal.value = {
    ...deal,
    stageTitle: column?.title,
    stageId: column?.stage_id,
    deal_type: activeTypeTab.value
  }
  // Normal card open -> view mode only.
  autoEditSection.value = null
  showViewDealModal.value = true
}

// Shareable link: an open deal puts ?deal=ID in the URL (like leads' ?lead=ID); closing
// removes it. Opening such a link is handled by kanban_deal.vue.
const dealRoute = useRoute()
const dealRouter = useRouter()

watch(showViewDealModal, (isOpen) => {
  if (!isOpen) autoEditSection.value = null
  if (isOpen && selectedDeal.value?.id) {
    setDealQuery(dealRouter, dealRoute, selectedDeal.value.id)
  } else if (!isOpen) {
    clearDealQuery(dealRouter, dealRoute)
  }
})

// Notification helper
const showNotification = (message, type = 'info') => {
  const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true
  })
  
  const iconMap = {
    'success': 'success',
    'error': 'error',
    'warning': 'warning',
    'info': 'info'
  }
  
  Toast.fire({
    icon: iconMap[type] || 'info',
    title: message
  })
}
const infiniteScrollKey = computed(() =>
  columns.value.map((column) => `${column.stage_id}:${column.hasMoreDeals ? 1 : 0}`).join('|')
)

watch(infiniteScrollKey, () => {
  setupInfiniteScroll();
});

// Lifecycle hooks
onMounted(async () => {
  // Listen before the first load: a shared deal link (?deal=ID) switches the deal type
  // while this first fetch is still running — that switch must not be missed, or the
  // board keeps the previous type's stages.
  window.addEventListener('kanban-deal-type-change', onExternalDealTypeChange);
  window.addEventListener('kanban-deals-set-board-view', onExternalBoardViewChange);
  window.dispatchEvent(new CustomEvent('kanban-deals-board-view', { detail: boardView.value }))
  try {
    await fetchDeals(true);
  } finally {
    markKanbanReady();
  }
  nextTick(() => {
    updateScrollArrows();
    setupInfiniteScroll();
  });
  window.addEventListener('resize', updateScrollArrows);
  window.addEventListener('echo-ready', initializeDealUpdates);
  document.addEventListener('scroll', onMobileDealsScroll, { capture: true, passive: true });
  dealEchoInitTimer = setTimeout(() => {
    initializeDealUpdates();
  }, 1000);
});

onUnmounted(() => {
  if (dealEchoInitTimer) {
    clearTimeout(dealEchoInitTimer);
    dealEchoInitTimer = null;
  }
  resetMobilePressState();
  closeMobileActionSheet();
  onDealDragEnd();
  stopScroll();
  window.removeEventListener('resize', updateScrollArrows);
  window.removeEventListener('echo-ready', initializeDealUpdates);
  document.removeEventListener('scroll', onMobileDealsScroll, { capture: true });
  if (mobileDealScrollRaf) cancelAnimationFrame(mobileDealScrollRaf);
  window.removeEventListener('kanban-deal-type-change', onExternalDealTypeChange);
  window.removeEventListener('kanban-deals-set-board-view', onExternalBoardViewChange);
  cleanup();
  disconnectInfiniteObservers();
});

// Watch for filter changes
watch(() => props.filters, () => {
  fetchDeals(true)
}, { deep: true })

// Expose methods
defineExpose({
  fetchDeals,
  currentDealType: activeTypeTab,
    openDealModal,      
    handleDealCreated  
})
</script>

<style scoped>
.deals-tab-content {
  padding: 0 6px 8px 4px;
  min-height: 500px;
  font-family: var(--deal-font, 'Inter', ui-sans-serif, sans-serif);
  position: relative;
}

.deals-tab-content--list {
  display: flex;
  flex-direction: column;
  flex: 0 0 auto;
  /* DealListView measures itself to end at the window bottom; this wrapper only wraps
     it (no viewport min-height, which pushed the list — and its pager — below the fold). */
  min-height: 0;
  height: auto;
  overflow: hidden;
  padding-bottom: 0;
}

.deals-tab-content--list :deep(.deal-list) {
  min-height: 0;
}

.deals-type-tabs {
  margin: 0 0 6px 0;
}

.deals-type-tab {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 14px;
  border-radius: 100px;
  border: none;
  font-family: var(--deal-font, 'Inter', ui-sans-serif, sans-serif);
  font-size: 12px;
  font-weight: 500;
  color: #64748B;
  background: #F1F5F9;
  cursor: pointer;
  transition: all 0.2s;
}

.deals-type-tab:hover {
  color: #1E293B;
  background: #E2E8F0;
}

.deals-type-tab.active {
  background: #0F172A;
  color: #fff;
}

.deals-type-tab .tab-icon {
  font-size: 14px;
}

/* Kanban Outer Container */
.kanban-outer {
  position: relative;
  display: flex;
  flex-direction: column;
  width: 100%;
  height: calc(100dvh - 118px);
  min-height: 520px;
  padding-bottom: 12px;
  box-sizing: border-box;
}

.kanban-container {
  height: 100%;
  overflow-x: auto;
  overflow-y: hidden;
  width: 100%;
  touch-action: pan-x pan-y;
  -webkit-overflow-scrolling: touch;
  overscroll-behavior-x: contain;
  scrollbar-width: thin;
  scrollbar-color: #cbd5e1 transparent;
  position: relative;
}

.kanban-container::-webkit-scrollbar {
  height: 8px;
}

.kanban-container::-webkit-scrollbar-track {
  background: transparent;
}

.kanban-container::-webkit-scrollbar-thumb {
  background-color: #cbd5e1;
  border-radius: 4px;
}

.kanban-container::-webkit-scrollbar-thumb:hover {
  background-color: #94a3b8;
}

.kanban-wrapper {
  height: 100%;
  width: max-content;
  min-width: 100%;
  min-height: 100%;
  display: flex !important;
  flex-wrap: nowrap !important;
  flex-shrink: 0;
  align-items: stretch !important;
  gap: 10px;
}


.kanban-column {
  min-width: 247px;
  width: 247px;
  max-width: 247px;
  background-color: transparent;
  border-radius: 12px;
  border: none;
  align-self: stretch;
  min-height: calc(100dvh - 140px);
  height: calc(100dvh - 140px);
  flex-shrink: 0;
  overflow: visible;
  position: relative;
  display: flex;
  flex-direction: column;
  box-sizing: border-box;
}

.kanban-column:not(:first-child) {
  border-left: none;
  padding-left: 10px;
  margin-left: 2px;
}

.kanban-column:not(:first-child)::before {
  content: '';
  position: absolute;
  left: 0;
  top: 8px;
  bottom: 8px;
  width: 1px;
  background: linear-gradient(
    180deg,
    transparent 0%,
    rgba(var(--color-primary-rgb), 0.28) 12%,
    rgba(var(--color-primary-rgb), 0.38) 50%,
    rgba(var(--color-primary-rgb), 0.28) 88%,
    transparent 100%
  );
  pointer-events: none;
  z-index: 1;
}

.kanban-column > div {
  display: flex;
  flex-direction: column;
  flex: 1 1 auto;
  min-height: 100%;
  height: 100%;
}

.kanban-column .card-body {
  display: flex;
  flex-direction: column;
  flex: 1 1 auto;
  min-height: 100%;
  height: 100%;
}

.column-content {
  background: transparent;
  border-radius: 0;
}

.column-header {
  min-height: 40px;
  width: 100%;
  margin: 0;
  padding: 8px 10px !important;
  border-top-left-radius: 10px;
  border-top-right-radius: 10px;
  border-bottom-right-radius: 0;
  border-bottom-left-radius: 0;
  border: none;
  box-shadow: none;
  position: relative;
  z-index: 1;
  overflow: hidden;
  clip-path: none;
  gap: 8px;
}

.column-header__metrics {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  flex-shrink: 0;
  margin-left: auto;
}

.column-metric {
  font-family: var(--deal-font, 'Inter', ui-sans-serif, sans-serif);
  font-weight: 700;
  font-size: 12px;
  line-height: 1.2;
  color: #0B0736;
  white-space: nowrap;
}

.column-metric--count {
  font-size: 13px;
}

.column-metric-sep {
  font-weight: 700;
  font-size: 12px;
  color: rgba(11, 7, 54, 0.45);
}

.column-header .header-title {
font-weight: 700;
    font-style: SemiBold;
    font-size: 12px;
    line-height: 1.2;
    color: #0B0736;
    margin: 0;
}

.column-header .stage-circle {
  width: 18px;
  height: 18px;
  min-width: 18px;
  border-radius: 50%;
  border: 1px solid rgba(1, 6, 44, 0.12);
  background: rgba(255, 255, 255, 0.55);
  display: flex;
  align-items: center;
  justify-content: center;
}
.column-header::before {
  content: "";
  display: none;
}
.column-menu-icon {
  font-size: 18px;
  color: rgba(1, 6, 44, 0.5);
}

/* Column content scroll */
.column-content-scrollable {
  flex: 1 1 auto;
  overflow-y: auto;
  overflow-x: clip;
  min-height: calc(100dvh - 180px);
  height: calc(100dvh - 180px);
  display: flex;
  flex-direction: column;
  scrollbar-width: none;
  transition: scrollbar-color 0.2s ease;
  touch-action: pan-x pan-y;
  -webkit-overflow-scrolling: touch;
  overscroll-behavior-x: auto;
  overscroll-behavior-y: contain;
}

.column-content-scrollable::-webkit-scrollbar {
  width: 0;
  transition: width 0.2s ease;
}

.kanban-column:hover .column-content-scrollable {
  scrollbar-width: thin;
  scrollbar-color: #cbd5e1 #f1f5f9;
}

.kanban-column:hover .column-content-scrollable::-webkit-scrollbar {
  width: 6px;
}

.kanban-column:hover .column-content-scrollable::-webkit-scrollbar-track {
  background: #f1f5f9;
}

.kanban-column:hover .column-content-scrollable::-webkit-scrollbar-thumb {
  background: #cbd5e1;
}

.kanban-column:hover .column-content-scrollable::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}

/* Stage circle and dot */
.stage-circle {
  width: 15px;
  height: 15px;
  border-radius: 50%;
  border: 1px solid #E2E8F0;
  background: #FFFFFF;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.stage-dot {
  width: 9px;
  height: 9px;
  border-radius: 50%;
}

.header-title {
  font-family: var(--deal-font, 'Inter', ui-sans-serif, sans-serif);
  font-weight: 700;
  font-size: 12px;
  line-height: 1.2;
  color: #0B0736;
  margin: 0;
}

.header-title-wrapper {
  cursor: pointer;
  flex: 1;
  min-width: 0;
}

.header-title-wrapper:hover .header-title {
  text-decoration: underline;
}

.header-title-input {
  font-weight: 600;
  font-size: 13px;
  color: #0B0736;
  background: rgba(255, 255, 255, 0.2);
  border: 1px solid rgba(255, 255, 255, 0.4);
  border-radius: 4px;
  padding: 2px 6px;
  outline: none;
  flex: 1;
  min-width: 0;
}

.header-title-input:focus {
  background: rgba(255, 255, 255, 0.3);
  border-color: rgba(255, 255, 255, 0.6);
}

/* Kanban card — font, colors, border and shadow match the lead card (leads.vue .kanban-card). */
.kanban-card-figma {
  /* Spacing matches the lead card too: p-12, title mb-12, rows mb-8, cards mb-10. */
  padding: 12px !important;
  font-family: Montserrat, ui-sans-serif, sans-serif;
  color: #1e293b;
  border: 1px solid rgba(30, 27, 46, 0.14);
  border-radius: 14px;
  box-shadow: 0 2px 10px rgba(30, 27, 46, 0.08);
  background: #ffffff;
  transition: box-shadow 0.15s ease, border-color 0.15s ease;
  margin-bottom: 10px;
}

.kanban-card-top {
  margin-bottom: 12px;
}

.kanban-card-divider {
  border: 0;
  border-top: 1px solid #e8ecf4;
  margin: 4px 0 6px;
  opacity: 1;
}

.task-info {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.date-created-line {
  font-family: Montserrat, ui-sans-serif, sans-serif;
  font-size: 10px;
  line-height: 1.3;
  color: #8b8798;
}

.date-created-label {
  font-weight: 500;
  margin-right: 6px;
  color: #8b8798;
}

.date-created-value {
  font-weight: 500;
  font-size: 11px;
  color: #353535;
}

.assigned-by-line {
  font-family: Montserrat, ui-sans-serif, sans-serif;
  font-size: 11px;
  font-weight: 500;
  color: #353535;
}

.kanban-card-footer-avatar {
  width: 26px;
  height: 26px;
}

/* Kanban Card */
.task-title {
  font-family: Montserrat, ui-sans-serif, sans-serif;
  font-weight: 700;
  font-size: 13px;
  line-height: 19px;
  letter-spacing: -0.2px;
  color: #1a1528;
}

.task-header {
  align-items: flex-start;
}

.info-label {
  font-family: Montserrat, ui-sans-serif, sans-serif;
  color: #8b8798;
  font-weight: 500;
  font-size: 10px !important;
}

.info-value {
  font-family: Montserrat, ui-sans-serif, sans-serif;
  font-weight: 500;
  font-size: 11px;
  line-height: 12px;
  color: #353535;
}

/* Buyer name: same as the lead card's "Name" value (a plain info-value). */
.info-value--primary {
  font-weight: 500 !important;
  font-size: 11px !important;
  line-height: 12px !important;
  color: #353535 !important;
}

.date-info {
  font-family: Montserrat, ui-sans-serif, sans-serif;
  font-weight: 500;
  font-size: 10px;
  line-height: 1.25;
  color: #8b8798;
}

.kanban-card .info-label,
.kanban-card .date-created-label {
  color: #8b8798 !important;
}

.kanban-card .info-value,
.kanban-card .date-created-value {
  color: #353535 !important;
}

.kanban-card .task-title {
  color: #1a1528 !important;
}

.kanban-card .info-value--primary {
  color: #353535 !important;
}

[data-theme=dark] .kanban-card-figma,
[data-theme=dark] .kanban-card {
  background: #1e293b !important;
  border-color: #334155 !important;
}

[data-theme=dark] .kanban-card .task-title {
  color: #f8fafc !important;
}

[data-theme=dark] .kanban-card .info-value,
[data-theme=dark] .kanban-card .info-value--primary,
[data-theme=dark] .kanban-card .date-created-value {
  color: #e2e8f0 !important;
}

[data-theme=dark] .kanban-card .info-label,
[data-theme=dark] .kanban-card .date-created-label {
  color: #cbd5e1 !important;
}

[data-theme=dark] .kanban-card-divider {
  border-top-color: #334155;
}

.column-content.p-6 {
  padding: 6px !important;
}

.kanban-card:hover {
  transform: none;
  border-color: rgba(30, 27, 46, 0.22);
  box-shadow: 0 4px 14px rgba(30, 27, 46, 0.12);
}

/* ───────── Desktop board: same look as the leads board (leads.vue) ───────── */
/* Fixed 60px height: the kanban height below subtracts it. */
.board-head {
  display: flex;
  align-items: center;
  gap: 12px;
  height: 60px;
  min-width: 0;
  padding: 0 8px 10px;
  box-sizing: border-box;
  flex-shrink: 0;
  font-family: Montserrat, Inter, system-ui, sans-serif;
}

.deals-tab-content:not(.deals-tab-content--mobile) .kanban-outer {
  height: calc(100dvh - 118px - 60px);
  min-height: 460px;
}

.board-head .lfs {
  display: flex;
  flex-wrap: nowrap;
  overflow-x: auto;
  scrollbar-width: none;
  align-items: center;
  gap: 8px 10px;
  width: fit-content;
  max-width: 100%;
  min-width: 0;
  padding: 8px 12px;
  border: 1px solid rgba(226, 224, 236, 0.9);
  border-radius: 16px;
  background: rgba(255, 255, 255, 0.82);
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.9),
    0 8px 18px -14px rgba(40, 20, 70, 0.35);
}

.board-head .lfs-label {
  font-size: 11px;
  font-weight: 600;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: #b0acb8;
  white-space: nowrap;
}

.board-head .lfs-divider {
  width: 1px;
  height: 22px;
  margin: 0 2px 0 4px;
  background: #e6e4ee;
  flex-shrink: 0;
}

.board-head .lfs-pill {
  --pill-accent: var(--color-primary);
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 32px;
  padding: 0 12px;
  border-radius: 999px;
  border: 1px solid #eceaf1;
  background: #ffffff;
  color: #1c1917;
  font-size: 13px;
  font-weight: 600;
  line-height: 1;
  white-space: nowrap;
  flex-shrink: 0;
  box-shadow: 0 1px 1px rgba(30, 20, 50, 0.04);
}

.board-head .lfs-pill--skeleton {
  position: relative;
  width: 96px;
  animation: deal-stat-pulse 1.6s ease-in-out infinite;
}

.board-head .lfs-pill--skeleton::after {
  content: '';
  position: absolute;
  left: 12px;
  top: 12px;
  width: 56px;
  height: 8px;
  border-radius: 999px;
  background: #ece9f0;
}

@keyframes deal-stat-pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.72; }
}

@media (prefers-reduced-motion: reduce) {
  .board-head .lfs-pill--skeleton { animation: none; }
}

.board-head .lfs-pill--value { --pill-accent: #16a34a; }
.board-head .lfs-pill--won { --pill-accent: #16a34a; }
.board-head .lfs-pill--lost { --pill-accent: #ef4444; }

.board-head .lfs-pill__icon {
  display: inline-flex;
  flex-shrink: 0;
  font-size: 14px;
  color: var(--pill-accent);
}

.board-head .lfs-pill__label {
  color: var(--pill-accent);
  font-weight: 600;
}

.board-head .lfs-pill__count {
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  color: #1c1917;
}

.board-view-switch {
  display: inline-flex;
  align-items: center;
  flex: 0 0 auto;
  gap: 4px;
  margin-left: auto;
  padding: 4px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.92);
  border: 1px solid rgba(226, 232, 240, 0.9);
  box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
}

.board-view-switch__btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 34px;
  height: 34px;
  padding: 0;
  border: none;
  border-radius: 999px;
  background: transparent;
  color: #64748b;
  font-size: 15px;
  cursor: pointer;
}

.board-view-switch__btn:focus-visible {
  outline: 2px solid var(--color-primary);
  outline-offset: 2px;
}

.board-view-switch__btn.is-active {
  background: var(--gradient-primary);
  color: #fff;
  -webkit-text-fill-color: #fff;
  box-shadow: 0 6px 16px rgba(var(--color-primary-rgb), 0.28);
}

/* Columns fill the space left under the board head. */
.kanban-outer:not(.kanban-outer--mobile) .kanban-container {
  flex: 1 1 0;
  min-height: 0;
}

.kanban-outer:not(.kanban-outer--mobile) .kanban-wrapper {
  gap: 14px;
}

.kanban-outer:not(.kanban-outer--mobile) .kanban-column {
  min-width: 252px;
  width: 252px;
  max-width: 252px;
  height: 100%;
  min-height: 0;
  padding: 0 0 8px;
  margin-left: 0;
  border-radius: 18px;
  overflow: hidden;
}

.kanban-outer:not(.kanban-outer--mobile) .kanban-column::before {
  display: none;
  content: none;
}

.kanban-outer:not(.kanban-outer--mobile) .column-content-scrollable {
  flex: 1 1 0;
  height: auto;
  min-height: 0;
  padding: 8px !important;
  background: rgba(255, 255, 255, 0.62);
  border-radius: 0 0 18px 18px;
}

/* Stages: same well as the lead stages — no frame, only the card area is tinted.
   !important beats the shared pill rules in resources/css/kanban-layout.css (leads do the same). */
.kanban-outer:not(.kanban-outer--mobile) .kanban-column,
.kanban-outer:not(.kanban-outer--mobile) .kanban-column:not(:first-child) {
  background: transparent !important;
  border: none !important;
  box-shadow: none !important;
}

/* Stage header = lead stage header: stage colour, dot, name, count · value. */
.kanban-outer:not(.kanban-outer--mobile) .kanban-column .column-header.column-header--solid {
  background: rgb(from var(--column-color, var(--color-primary)) r g b / 0.92) !important;
  min-height: 36px !important;
  padding: 7px 12px !important;
  border-radius: 18px 18px 0 0 !important;
  border: none !important;
  box-shadow: none !important;
  clip-path: none !important;
  overflow: visible;
}

.column-header__dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  flex-shrink: 0;
}

.column-header--solid .header-title {
  font-family: Montserrat, Inter, system-ui, sans-serif;
  font-size: 13px;
  font-weight: 600;
  letter-spacing: -0.01em;
  color: inherit !important;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.column-header--solid .header-title-wrapper:hover .header-title {
  text-decoration: none;
  opacity: 0.85;
}

.column-header--solid .header-title-input {
  font-size: 12px;
  color: #0f0f12;
  background: rgba(255, 255, 255, 0.75);
  border: 1px solid rgba(15, 15, 18, 0.25);
  border-radius: 6px;
}

.column-header--solid .column-metric,
.column-header--solid .column-metric-sep {
  font-family: Montserrat, Inter, system-ui, sans-serif;
  font-size: 12px;
  font-weight: 500;
  color: inherit;
  opacity: 0.8;
}

/* Desktop deal card = desktop lead card. */
.kanban-outer:not(.kanban-outer--mobile) .kanban-card-figma {
  padding: 13px 13px 11px !important;
  margin: 0 2px 10px;
  border: 1px solid #e6e6e6;
  border-radius: 12px;
  background: #ffffff;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
  user-select: none;
}

.kanban-outer:not(.kanban-outer--mobile) .kanban-card-figma:hover {
  border-color: #dcdcdc;
  box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08);
}

.kanban-card-figma .task-header {
  margin-bottom: 7px;
}

.kanban-card-figma .task-title {
  font-size: 12px;
  font-weight: 600;
  letter-spacing: -0.02em;
  line-height: 1.3;
  color: #111111 !important;
}

.deal-price-tag {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  flex-shrink: 0;
  height: 18px;
  padding: 0 6px;
  border: 1px solid #e6e6e6;
  border-radius: 6px;
  background: #f7f7f7;
  color: #404040;
  font-family: Montserrat, ui-sans-serif, sans-serif;
  font-size: 11px;
  font-weight: 600;
  white-space: nowrap;
}

.deal-price-tag iconify-icon {
  font-size: 11px;
}

.kanban-card-figma .task-info {
  gap: 3px;
}

.kanban-card-figma .client-name {
  display: flex;
  min-width: 0;
  font-family: Montserrat, system-ui, sans-serif;
  font-size: 11px;
  font-weight: 600;
  letter-spacing: -0.02em;
  line-height: 1.3;
  color: #111111;
}

.kanban-card-figma .client-name-text,
.kanban-card-figma .req-item span {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.kanban-card-figma .card-meta {
  display: flex;
  align-items: center;
  min-width: 0;
  overflow: hidden;
}

.kanban-card-figma .card-meta-item {
  min-width: 0;
  overflow: hidden;
  color: #8a8a8a;
  font-size: 9px;
  font-weight: 500;
  line-height: 1.35;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.kanban-card-figma .card-meta-item--by {
  flex: 1 1 0;
}

.kanban-card-figma .card-meta-item--fixed {
  flex: 0 0 auto;
  overflow: visible;
}

.kanban-card-figma .card-meta-item + .card-meta-item::before {
  content: '·';
  margin: 0 4px;
  color: #d4d4d4;
}

.kanban-card-figma .req-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  align-items: center;
  gap: 5px 8px;
  margin-top: 2px;
  padding-top: 7px;
  border-top: 1px solid #eeeeee;
}

.kanban-card-figma .req-item {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  min-width: 0;
  color: #262626;
  font-size: 10px;
  font-weight: 500;
  letter-spacing: -0.01em;
  line-height: 1.25;
}

.kanban-card-figma .req-item iconify-icon {
  flex-shrink: 0;
  color: #8a8a8a;
  font-size: 10px;
}

.kanban-card-figma .card-foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  min-width: 0;
  margin-top: 6px;
  padding-top: 8px;
  border-top: 1px solid #eeeeee;
}

.kanban-card-figma .card-foot-person {
  display: flex;
  align-items: center;
  gap: 8px;
  flex: 1 1 0;
  min-width: 0;
}

.kanban-card-figma .card-foot .avatar-sm {
  width: 22px;
  height: 22px;
  box-shadow: 0 0 0 1px #f0f0f0;
}

.kanban-card-figma .card-foot-avatar {
  width: 22px;
  height: 22px;
  border-radius: 999px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: #fafafa;
  color: #404040;
  font-size: 11px;
  box-shadow: 0 0 0 1px #f0f0f0;
}

.kanban-card-figma .card-foot-name {
  flex: 1 1 auto;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  color: #171717;
  font-size: 12px;
  font-weight: 500;
  letter-spacing: -0.01em;
  line-height: 1.3;
  cursor: pointer;
}

.kanban-card-figma .card-foot-end {
  display: inline-flex;
  align-items: center;
  justify-content: flex-end;
  gap: 8px;
  margin-left: auto;
  flex-shrink: 0;
}

.kanban-card-figma .card-foot-activity-date {
  color: #8a8a8a;
  font-size: 11px;
  font-weight: 500;
  font-variant-numeric: tabular-nums;
  line-height: 1.3;
  white-space: nowrap;
}

.kanban-card-figma .card-foot-source {
  display: inline-flex;
  align-items: center;
  flex: 0 0 auto;
}

[data-theme=dark] .board-head .lfs,
[data-theme=dark] .board-head .lfs-pill,
[data-theme=dark] .board-view-switch {
  background: #1e293b;
  border-color: #334155;
}

[data-theme=dark] .board-head .lfs-pill__count,
[data-theme=dark] .kanban-card-figma .client-name,
[data-theme=dark] .kanban-card-figma .card-foot-name,
[data-theme=dark] .kanban-card-figma .req-item {
  color: #e2e8f0;
}

[data-theme=dark] .kanban-outer:not(.kanban-outer--mobile) .column-content-scrollable {
  background: rgba(15, 23, 42, 0.55);
}

[data-theme=dark] .kanban-card-figma .req-row,
[data-theme=dark] .kanban-card-figma .card-foot {
  border-top-color: #334155;
}

[data-theme=dark] .deal-price-tag {
  background: #0f172a;
  border-color: #334155;
  color: #e2e8f0;
}

.mobile-pressing {
  transform: scale(0.985);
  box-shadow: 0 4px 18px rgba(2, 6, 23, 0.18);
  transition: transform 0.12s ease, box-shadow 0.12s ease;
}

.mobile-action-origin {
  border-color: var(--color-primary) !important;
  box-shadow: 0 0 0 2px rgba(250, 163, 0, 0.25);
}

.avatar-sm {
  width: 32px;
  height: 32px;
  object-fit: cover;
}

.border-neutral-200 {
  border-color: #E2E8F0;
}

.tasks-list {
  min-height: 100%;
  height: 100%;
  flex: 1 1 auto;
  display: flex;
  flex-direction: column;
  gap: 8px;
  font-family: Montserrat, ui-sans-serif, sans-serif;
}

.min-height-cards {
  min-height: 100%;
  height: 100%;
}

/* Draggable styles */
.ghost {
  opacity: 0.5;
  background: #c8ebfb;
}

.dragging {
  cursor: grabbing;
}

.cursor-pointer {
  cursor: pointer;
}

.cursor-move {
  cursor: move;
}

/* Navigation arrows */
.kanban-nav-zone {
  position: absolute;
  top: 0;
  bottom: 0;
  width: 48px;
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 2;
  cursor: pointer;
}

.kanban-nav-zone-left {
  left: 0;
}

.kanban-nav-zone-right {
  right: 0;
}

.kanban-nav-arrow {
  width: 36px;
  height: 72px;
  background: #ffffff5c;
  box-shadow: 2px 0 12px rgba(0, 0, 0, 0.08), 0 2px 8px rgba(0, 0, 0, 0.06);
  border: none;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: box-shadow 0.2s ease, background 0.2s ease;
  pointer-events: none;
}

.kanban-nav-zone:hover .kanban-nav-arrow {
  box-shadow: 3px 0 16px rgba(0, 0, 0, 0.1), 0 3px 12px rgba(0, 0, 0, 0.08);
}

.kanban-nav-arrow-icon {
  font-size: 24px;
  font-weight: 600;
  color: #0f172a;
}

.kanban-nav-arrow-left {
  border-radius: 0 36px 36px 0;
  padding-left: 4px;
}

.kanban-nav-arrow-right {
  border-radius: 36px 0 0 36px;
  padding-right: 4px;
}

/* Empty states */
.kanban-empty-state {
  position: absolute;
  inset: 24px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 12px;
  color: #64748B;
  text-align: center;
  padding: 24px;
}

.kanban-empty-icon {
  font-size: 48px;
  color: #94a3b8;
}

.kanban-empty-title {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
  color: #334155;
}

.kanban-empty-text {
  margin: 0;
  font-size: 14px;
  max-width: 360px;
}

.kanban-empty-btn {
  margin-top: 8px;
  padding: 8px 16px;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
  background: #fff;
  color: #334155;
  font-size: 14px;
  cursor: pointer;
}

.kanban-empty-btn:hover {
  background: #f8fafc;
}

.kanban-loading .kanban-empty-title {
  color: #64748B;
}

.kanban-empty-spinner {
  width: 40px;
  height: 40px;
  border: 3px solid #e2e8f0;
  border-top-color: #3b82f6;
  border-radius: 50%;
  animation: kanban-spin 0.8s linear infinite;
}

@keyframes kanban-spin {
  to { transform: rotate(360deg); }
}

.kanban-error-state .kanban-empty-icon {
  color: #ef4444;
}

.object-fit-cover {
  object-fit: cover;
}

.w-100 {
  width: 100%;
}

.h-100 {
  height: 100%;
}
.stage-modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1050;
}

.stage-modal {
    background: white;
    padding: 24px;
    border-radius: 12px;
    width: 400px;
}

.mobile-action-sheet-overlay {
  position: fixed;
  inset: 0;
  background: rgba(9, 14, 34, 0.35);
  z-index: 2500;
  display: flex;
  align-items: flex-end;
}

.mobile-action-sheet {
  width: 100%;
  background: #fff;
  border-radius: 20px 20px 0 0;
  padding: 10px 14px calc(14px + env(safe-area-inset-bottom, 0px));
  box-shadow: 0 -8px 24px rgba(15, 23, 42, 0.18);
}

.mobile-action-sheet-handle {
  width: 42px;
  height: 4px;
  background: #d1d5db;
  border-radius: 999px;
  margin: 0 auto 8px;
}

.mobile-action-sheet-title {
  font-size: 14px;
  font-weight: 600;
  color: #111827;
  margin-bottom: 8px;
}

.mobile-action-item {
  width: 100%;
  border: 1px solid #e5e7eb;
  background: #fff;
  border-radius: 12px;
  min-height: 44px;
  margin-bottom: 8px;
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 0 12px;
  color: #111827;
  font-size: 14px;
  font-weight: 500;
}

.mobile-action-item.active {
  border-color: var(--color-primary);
  background: #fff8eb;
}

.mobile-action-panel {
  border: 1px solid #eef2f7;
  border-radius: 12px;
  padding: 10px;
  max-height: 42vh;
  overflow-y: auto;
}

.mobile-action-panel-title {
  font-size: 13px;
  font-weight: 600;
  color: #374151;
  margin-bottom: 8px;
}

.mobile-action-loading {
  font-size: 13px;
  color: #6b7280;
  padding: 8px 2px;
}

.mobile-list-item {
  width: 100%;
  border: 1px solid #e5e7eb;
  background: #fff;
  border-radius: 10px;
  min-height: 40px;
  padding: 0 10px;
  text-align: left;
  color: #111827;
  font-size: 13px;
  margin-bottom: 6px;
}

.mobile-list-item:active {
  background: #f8fafc;
}

@media (max-width: 768px) {
  .deals-tab-content--mobile {
    padding: 0 8px;
  }

  .deals-tab-content--mobile .deals-type-tabs {
    overflow-x: auto;
    flex-wrap: nowrap;
    padding-bottom: 2px;
    margin-bottom: 10px !important;
    scrollbar-width: none;
  }

  .deals-tab-content--mobile .deals-type-tabs::-webkit-scrollbar {
    display: none;
  }

  .deals-tab-content--mobile .deals-type-tab {
    height: 30px;
    font-size: 11px;
    flex-shrink: 0;
    white-space: nowrap;
    padding: 0 10px;
  }

  /* Mobile = like the leads board: stage pills on top, one stage below, and the PAGE
     scrolls (no fixed-height box scrolling both ways inside the page). */
  .kanban-outer--mobile {
    height: auto !important;
    min-height: 0;
    overflow: visible;
    padding-bottom: calc(88px + env(safe-area-inset-bottom, 0px));
  }

  .kanban-container--mobile {
    overflow: visible !important;
    height: auto !important;
    max-height: none !important;
    touch-action: pan-y;
    padding: 4px 0 16px !important;
  }

  .kanban-container--mobile .kanban-wrapper {
    width: 100% !important;
    min-width: 0 !important;
    display: flex !important;
    flex-direction: column !important;
    flex-wrap: nowrap;
    gap: 0;
    height: auto !important;
  }

  .kanban-container--mobile .kanban-column {
    flex: 0 0 auto !important;
    width: 100% !important;
    min-width: 0 !important;
    max-width: 100% !important;
    height: auto !important;
    min-height: 0 !important;
    /* Same stage frame as the mobile leads board: outlined in a soft tint of the stage
       colour, a wash of that colour fading to white, and a faint glow. */
    border: 1px solid #e9d5ff !important;
    border: 1px solid color-mix(in srgb, var(--column-color, #733E87) 45%, #ffffff) !important;
    border-radius: 20px !important;
    overflow: hidden;
    background: #ffffff !important;
    background: linear-gradient(
      180deg,
      color-mix(in srgb, var(--column-color, #733E87) 10%, #ffffff) 0%,
      #ffffff 220px
    ) !important;
    box-shadow:
      0 1px 2px rgba(15, 23, 42, 0.04),
      0 14px 30px -18px var(--column-color, rgba(115, 62, 135, 0.45)) !important;
    padding: 10px 8px !important;
  }

  .kanban-container--mobile .kanban-column::before {
    display: none !important;
  }

  .kanban-container--mobile .kanban-column > div,
  .kanban-container--mobile .kanban-column .card-body {
    height: auto !important;
    min-height: 0 !important;
  }

  /* Stage name/count/value live in the pills + summary line on mobile. */
  .kanban-container--mobile .column-header {
    display: none !important;
  }

  .kanban-container--mobile .column-content-scrollable {
    overflow: visible !important;
    min-height: 0 !important;
    height: auto !important;
    max-height: none !important;
    padding: 0 !important;
  }

  .kanban-container--mobile .tasks-list {
    min-height: 0;
    display: flex;
    flex-direction: column;
    gap: 10px;
  }

  .kanban-container--mobile .kanban-card-figma {
    position: relative;
    margin: 0 !important;
    padding: 12px 12px 12px 15px !important;
    border: 1px solid var(--color-border, #e8e6ee) !important;
    border-radius: 16px !important;
    box-shadow: 0 8px 20px -14px rgba(15, 23, 42, 0.22) !important;
    overflow: hidden;
  }

  .kanban-container--mobile .kanban-card-figma::after {
    content: '';
    position: absolute;
    top: 0;
    bottom: 0;
    left: 0;
    width: 3px;
    background: var(--column-color, var(--color-primary, #733E87));
    pointer-events: none;
  }

  /* Mobile: only the stage picked in the pill row is shown. */
  .kanban-container--mobile .kanban-column.kanban-column--mobile-hidden {
    display: none !important;
  }

  .deal-skeleton--mobile {
    min-height: 0 !important;
  }

  .deal-skeleton--mobile :deep(.kbs-col) {
    flex: 1 1 100% !important;
  }

  .deal-mobile-head {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 2px 0 8px;
  }

  .deal-mobile-stages {
    display: flex;
    align-items: center;
    gap: 8px;
    overflow-x: auto;
    overflow-y: hidden;
    /* Room after the last pill so it never sits flush on the screen edge, and a soft
       fade on the right that hints the row scrolls sideways. */
    padding: 2px 28px 2px 12px;
    scroll-padding-inline: 12px 28px;
    -webkit-overflow-scrolling: touch;
    touch-action: pan-x;
    scrollbar-width: none;
    -webkit-mask-image: linear-gradient(90deg, #000 calc(100% - 28px), transparent);
    mask-image: linear-gradient(90deg, #000 calc(100% - 28px), transparent);
  }

  .deal-mobile-stages::-webkit-scrollbar {
    display: none;
  }

  .deal-mobile-stages__pill {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    flex: 0 0 auto;
    height: 36px;
    padding: 0 12px 0 10px;
    border: 1px solid var(--color-border, #e8e6ee);
    border-radius: 999px;
    background: var(--color-surface, #ffffff);
    color: var(--color-text-primary, #171717);
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
    cursor: pointer;
  }

  .deal-mobile-stages__pill:active {
    transform: scale(0.97);
  }

  .deal-mobile-stages__pill.is-active {
    background: #0f172a;
    border-color: #0f172a;
    color: #ffffff;
  }

  .deal-mobile-stages__dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    flex-shrink: 0;
  }

  .deal-mobile-stages__count {
    color: var(--color-text-secondary, #64748b);
    font-size: 12px;
    font-weight: 500;
  }

  .deal-mobile-stages__pill.is-active .deal-mobile-stages__count {
    color: rgba(255, 255, 255, 0.6);
  }

  .deal-mobile-summary {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    gap: 8px;
    padding: 0 4px 0 12px;
    font-size: 12px;
    color: var(--color-text-secondary, #64748b);
  }

  .deal-mobile-summary b {
    color: var(--color-text-primary, #171717);
    font-size: 13px;
    white-space: nowrap;
  }

  .mdeal {
    display: flex;
    flex-direction: column;
    gap: 8px;
  }

  .mdeal__head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 8px;
  }

  .mdeal__title {
    font-size: 15px;
    font-weight: 700;
    line-height: 1.25;
    color: var(--color-text-primary, #171717);
    min-width: 0;
    overflow-wrap: anywhere;
  }

  .mdeal__price {
    flex: none;
    font-size: 13px;
    font-weight: 700;
    color: var(--color-primary, #733E87);
    white-space: nowrap;
  }

  .mdeal__meta {
    font-size: 12px;
    color: var(--color-text-secondary, #64748b);
  }

  .mdeal__client {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
  }

  .mdeal__avatar {
    flex: none;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: var(--color-primary-light, #f1e9f5);
    color: var(--color-primary, #733E87);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 700;
  }

  .mdeal__client-copy {
    min-width: 0;
  }

  .mdeal__client-name {
    font-size: 14px;
    font-weight: 600;
    color: var(--color-text-primary, #171717);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  .mdeal__client-role {
    font-size: 12px;
    color: var(--color-text-secondary, #64748b);
  }

  .mdeal__foot {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    border-top: 1px solid var(--color-border, #f0eef3);
    padding-top: 8px;
    font-size: 12px;
    color: var(--color-text-secondary, #64748b);
  }

  .mdeal__person {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    min-width: 0;
  }

  .mdeal__person-avatar {
    flex: none;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    object-fit: cover;
  }

  .mdeal__person-avatar--fallback {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #e2e8f0;
    color: #64748b;
    font-size: 12px;
  }

  .mdeal__person-name {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  .mdeal__when {
    flex: none;
    white-space: nowrap;
  }

  .kanban-nav-zone {
    display: none !important;
  }
}


.assignedBy .avatar-sm{
      width: 28px;
    height: 28px;
}

.person-hover-anchor {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.person-hover-card {
    position: absolute;
    top: calc(100% + 8px);
    left: -10px;
    width: 188px;
    z-index: 60;
    border-radius: 11px;
    border: 1px solid #eadff0;
    background: #ffffff;
    box-shadow: 0 12px 28px rgba(76, 29, 110, 0.16);
    backdrop-filter: none;
    padding: 8px 9px 7px;
}

.person-hover-card-right {
    right: -10px;
    left: auto;
}

.person-hover-head {
    display: flex;
    align-items: center;
    gap: 7px;
    margin-bottom: 6px;
    min-width: 0;
}

.person-hover-avatar {
    width: 24px;
    height: 24px;
    border-radius: 999px;
    object-fit: cover;
    flex-shrink: 0;
    box-shadow: 0 0 0 2px #f4e9f8;
}

.person-hover-avatar-fallback {
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f7f1fa;
    color: var(--color-primary);
    font-size: 13px;
}

.person-hover-name {
    font-size: 12px;
    font-weight: 700;
    color: #1c1424;
    line-height: 1.15;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.person-hover-role {
    margin-top: 1px;
    font-size: 10px;
    font-weight: 600;
    color: var(--color-primary);
    line-height: 1.15;
}

.person-hover-line {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    font-size: 10px;
    padding-top: 4px;
    margin-top: 4px;
    border-top: 1px solid #f3eaf6;
}

.person-hover-line span {
    color: #94a3b8;
    font-weight: 600;
    flex-shrink: 0;
}

.person-hover-line b {
    color: #1c1424;
    font-weight: 700;
    text-align: right;
    max-width: 108px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.person-hover-pop-enter-active,
.person-hover-pop-leave-active {
    transition: opacity 0.14s ease, transform 0.14s ease;
}

.person-hover-pop-enter-from,
.person-hover-pop-leave-to {
    opacity: 0;
    transform: translateY(4px) scale(0.98);
}

</style>
<template>
  <div
    class="navbar-header"
    :class="{
      'navbar-header--mobile-compact': isMobileViewport,
      'navbar-header--kanban-mobile': isKanbanRoute && isMobileViewport,
      'navbar-header--lead-board': showLeadBoardHeader,
      'navbar-header--search-chips': isKanbanRoute && isMobileViewport && resolvedActiveFilters.length > 0,
      'navbar-header--dashboard-home': isDashboardHome,
      'navbar-header--property-detail': isPropertyDetailRoute && isMobileViewport,
      'navbar-header--agent-detail': isAgentDetailRoute && isMobileViewport,
    }"
  >
    <div
      class="navbar-header-toolbar"
    >
      <div v-if="showMobileCompactHeader" class="mob-module-toolbar">
        <div class="kanban-mob-toolbar__main kanban-mob-toolbar__main--board">
          <template v-if="showLeadBoardHeader">
            <button type="button" class="lead-board-id" aria-label="Profile" @click.stop="openProfilePanel">
              <img
                v-if="user && user.avatar && !mobileAvatarFailed"
                :src="user.avatar"
                alt=""
                class="lead-board-id__avatar"
                @error="mobileAvatarFailed = true"
              >
              <span v-else class="lead-board-id__avatar lead-board-id__avatar--letter" aria-hidden="true">{{ leadBoardInitial }}</span>
            </button>
            <!-- Page switch beside the photo (replaces the "name 👋" greeting). -->
            <button
              v-if="moduleHeaderTabs.length > 1"
              type="button"
              class="lead-board-switch lead-board-switch--pill"
              aria-label="Switch view (Leads / Lead Pool)"
              aria-haspopup="menu"
              :aria-expanded="kanbanSwitchOpen ? 'true' : 'false'"
              @click="toggleKanbanSwitch"
            >
              <span class="lead-board-switch__label">Leads</span>
              <span class="kanban-mob-title-chev lead-board-switch__chev" aria-hidden="true">
                <iconify-icon icon="lucide:chevron-down" />
              </span>
            </button>
            <span v-else class="lead-board-switch lead-board-switch--pill lead-board-switch--static">Leads</span>
            <div class="kanban-mob-toolbar__actions">
              <UaeNationalDayBadge />
              <OwnerPulseButton />
              <button v-if="!isAccountant" type="button" class="lead-board-add" @click="handleKanbanCreateNew">Add Lead</button>
              <NotificationBell
                ref="notificationBellMob"
                class="kanban-mob-notification"
                :sound-enabled="soundEnabled"
                :browser-notifications-enabled="browserNotificationsEnabled"
                @toggle="handleNotificationToggle"
              />
            </div>
          </template>
          <template v-else>
          <button
            v-if="!isDashboardHome"
            type="button"
            class="mob-header-back"
            :aria-label="showMobileHeaderBack ? mobileHeaderBackLabel : 'Go back'"
            @click="showMobileHeaderBack ? onMobileHeaderBack() : goBack()"
          >
            <iconify-icon icon="lucide:arrow-left" />
          </button>
          <BranchViewSwitch v-if="isDashboardHome" dropdown class="navbar-branch-view navbar-branch-view--mob-row" />
          <div class="kanban-mob-lead-select-wrap kanban-mob-lead-select-wrap--title">
            <button
              v-if="!showMobileHeaderBack && !isProjectsRoute && moduleHeaderTabs.length > 1"
              type="button"
              class="kanban-mob-title-btn kanban-mob-title-btn--menu"
              :aria-expanded="kanbanSwitchOpen ? 'true' : 'false'"
              aria-haspopup="menu"
              @click="toggleKanbanSwitch"
            >
              <span class="mob-nav-title-slot">
                <Transition name="mob-nav-title">
                  <span :key="kanbanMobileTitle" class="mob-nav-title">{{ kanbanMobileTitle }}</span>
                </Transition>
              </span>
              <span class="kanban-mob-title-chev" aria-hidden="true">
                <iconify-icon icon="lucide:chevron-down" />
              </span>
            </button>
            <span v-else class="kanban-mob-title-btn kanban-mob-title-btn--static">
              <span class="mob-nav-title-slot">
                <Transition name="mob-nav-title">
                  <span :key="animatedMobileTitle" class="mob-nav-title">{{ animatedMobileTitle }}</span>
                </Transition>
              </span>
            </span>
          </div>
          <div class="kanban-mob-toolbar__actions">
            <UaeNationalDayBadge />
            <OwnerPulseButton />
            <!-- No Kanban/List switch on mobile (same as leads): it pushed into the centred
                 page title. Mobile deals always use the stage-pill board. -->
            <NotificationBell
              ref="notificationBellMob"
              class="kanban-mob-notification"
              :sound-enabled="soundEnabled"
              :browser-notifications-enabled="browserNotificationsEnabled"
              @toggle="handleNotificationToggle"
            />
            <div class="kanban-mob-profile" ref="profileDropdownMob">
              <button
                type="button"
                class="kanban-mob-profile-btn"
                aria-label="Profile"
                @click.stop="openProfilePanel"
              >
                <img
                  v-if="user && user.avatar && !mobileAvatarFailed"
                  :src="user.avatar"
                  alt=""
                  class="kanban-mob-profile-img"
                  @error="mobileAvatarFailed = true"
                >
                <img
                  v-else
                  :src="userPlaceholder"
                  alt=""
                  class="kanban-mob-profile-img"
                >
              </button>
            </div>
          </div>
          </template>
        </div>

        <Teleport to="body">
          <div v-if="kanbanSwitchOpen && isMobileViewport && !isProjectsRoute && moduleHeaderTabs.length > 1" class="kanban-switch-root">
            <button type="button" class="kanban-switch-backdrop" aria-label="Close" @click="kanbanSwitchOpen = false" />
            <div class="kanban-switch-card" role="menu" aria-label="Choose view">
              <button
                v-for="tab in moduleHeaderTabs"
                :key="tab.id"
                type="button"
                class="kanban-switch-option"
                :class="{ 'is-active': tab.id === mobileHeaderTabValue }"
                :data-tour="tab.type === 'compare' ? 'property-compare-open' : undefined"
                role="menuitemradio"
                :aria-checked="tab.id === mobileHeaderTabValue ? 'true' : 'false'"
                @click="chooseKanbanSwitch(tab)"
              >
                <span class="kanban-switch-option__icon" aria-hidden="true">
                  <iconify-icon :icon="kanbanSwitchIcon(tab)" />
                </span>
                <span class="kanban-switch-option__label">{{ tab.label }}</span>
                <iconify-icon
                  v-if="tab.id === mobileHeaderTabValue"
                  icon="lucide:check"
                  class="kanban-switch-option__check"
                  aria-hidden="true"
                />
              </button>
            </div>
          </div>
        </Teleport>

        <div v-if="isKanbanRoute" class="kanban-mob-toolbar__search">
          <div
            class="search-area-column kanban-mob-toolbar__search-col"
            ref="searchDropdownAnchorRef"
          >
            <div class="kanban-mob-search-row">
              <div
                class="search-wrapper kanban-mob-toolbar__search-bar d-flex align-items-center"
                :class="{
                  'search-wrapper-has-selection': hasAnySearchCriteria,
                }"
                @click="canUseLeadSearchModal && openSearchModal()"
              >
              <div
                class="search-input-container flex-grow-1 kanban-mob-search-field"
                @click.stop="canUseLeadSearchModal && openSearchModal()"
              >
                <b-form-input
                  :placeholder="searchInputPlaceholder"
                  :model-value="resolvedActiveFilters.length ? '' : searchInputDisplay"
                  class="search-input"
                  :class="{ 'search-input--has-selection': hasAnySearchCriteria, 'search-input--loading': isSearchLoading }"
                  :readonly="!!resolvedActiveFilters.length"
                  :disabled="isAnyModalOpen"
                  @update:model-value="onSearchInputUpdate"
                  @focus="onSearchFocus"
                  @blur="onSearchBlur"
                  @click.stop="canUseLeadSearchModal && openSearchModal()"
                />
                <span
                  v-if="isSearchLoading"
                  class="search-input-spinner"
                  role="status"
                  aria-label="Searching"
                />
                <span v-else-if="!hasAnySearchCriteria" class="kanban-mob-search-glyph" aria-hidden="true">
                  <iconify-icon icon="lucide:search" />
                </span>
              </div>
              <button
                v-if="hasAnySearchCriteria"
                type="button"
                class="search-clear-btn"
                aria-label="Clear search"
                @click.stop="clearSearchFilter"
              >
                <iconify-icon icon="lucide:x" />
              </button>
            </div>
            <button
              v-if="canUseLeadSearchModal && activeKanbanTab !== 'deals'"
              type="button"
              class="kanban-mob-search-grid"
              aria-label="Search filters"
              @click.stop="openSearchModal()"
            >
              <iconify-icon :icon="showLeadBoardHeader ? 'lucide:sliders-horizontal' : 'lucide:layout-grid'" />
              <span v-if="resolvedActiveFilters.length" class="kanban-mob-search-grid__count">{{ resolvedActiveFilters.length }}</span>
            </button>
            <button
              v-if="showDuplicatesToggle"
              type="button"
              class="dup-only-toggle dup-only-toggle--mobile"
              :class="{ 'is-active': duplicatesOnly }"
              :aria-pressed="duplicatesOnly ? 'true' : 'false'"
              aria-label="Show only leads with duplicates"
              @click.stop="toggleDuplicatesOnly"
            >
              <iconify-icon icon="lucide:copy" aria-hidden="true" />
            </button>
            <button
              v-if="showDuplicatesToggle"
              type="button"
              class="dup-only-toggle dup-only-toggle--mobile dup-only-toggle--blacklist"
              :class="{ 'is-active': blacklistOnly }"
              :aria-pressed="blacklistOnly ? 'true' : 'false'"
              aria-label="Show only blacklisted leads"
              @click.stop="toggleBlacklistOnly"
            >
              <iconify-icon icon="lucide:ban" aria-hidden="true" />
            </button>
            <button
              v-if="showBrokerToggle"
              type="button"
              class="dup-only-toggle dup-only-toggle--mobile dup-only-toggle--broker"
              :class="{ 'is-active': brokerOnly }"
              :aria-pressed="brokerOnly ? 'true' : 'false'"
              aria-label="Show only broker leads"
              @click.stop="toggleBrokerOnly"
            >
              <iconify-icon icon="lucide:briefcase" aria-hidden="true" />
            </button>
            </div>
            <div
              v-if="resolvedActiveFilters.length"
              class="kanban-mob-search-chips"
              @click.stop
            >
              <button
                v-for="f in resolvedActiveFilters"
                :key="'mob-chip-' + f.id"
                type="button"
                class="kanban-mob-search-chip"
                @click.stop="removeFilter(f)"
              >
                <span class="kanban-mob-search-chip__label">{{ f.label }}</span>
                <span class="kanban-mob-search-chip__value">{{ f.value }}</span>
                <iconify-icon icon="lucide:x" aria-hidden="true" />
              </button>
            </div>
            <Teleport to="body">
              <div
                v-if="searchModalMounted && isMobileViewport"
                v-show="showSearchModal"
                ref="searchDropdownPanelRef"
                class="lead-search-dropdown-outer lead-search-dropdown-outer--teleport"
                :class="{ 'lead-search-dropdown-outer--mobile-sheet': isMobileLeadSearchSheet }"
                :style="isMobileLeadSearchSheet ? undefined : searchDropdownStyle"
                @mousedown.stop
                @click.stop
              >
                <DealSearchModal
                  v-if="activeKanbanTab === 'deals'"
                  :model-value="showSearchModal"
                  :as-dropdown="true"
                  :current-query="lastQuery"
                  :deal-type="kanbanDealType"
                  @update:model-value="onSearchModalModelUpdate"
                  @search="onDealSearch"
                />
                <LeadSearchModal
                  v-else
                  :model-value="showSearchModal"
                  :as-dropdown="true"
                  :initial-active-pill="activeFilter?.id"
                  :has-active-filters="(activeFilters && activeFilters.length) > 0"
                  :current-query="lastQuery"
                  @update:model-value="onSearchModalModelUpdate"
                  @search="onLeadSearch"
                />
              </div>
            </Teleport>
          </div>
        </div>
        <!-- No Dashboard / Leads / Listings / Deals pill row on the mobile home header:
             the bottom nav already links to those pages. -->
      </div>

      <template v-else>
      <div class="navbar-header-left">
        <div class="navbar-header-left-row">
          <button
            v-if="showBackButton && !isDashboardHome"
            type="button"
            class="sidebar-toggle back-button"
            @click="goBack"
            title="Go back"
            aria-label="Go back"
          >
            <iconify-icon icon="lucide:arrow-left" class="icon navbar-header-back-icon text-white" />
          </button>
          <button
            v-if="!isMobileViewport"
            type="button"
            class="sidebar-mobile-toggle"
            aria-label="Open navigation menu"
            @click="toggleMobileMenu"
          >
            <iconify-icon icon="heroicons:bars-3-solid" class="icon navbar-header-menu-icon" />
          </button>
          <nav
            v-if="showTopModuleNav && topModuleNavItems.length"
            class="top-module-nav"
            aria-label="Main modules"
          >
            <router-link
              v-for="item in topModuleNavItems"
              :key="item.id"
              :to="item.path"
              custom
              v-slot="{ navigate, href }"
            >
              <a
                :href="href"
                class="top-module-btn"
                :class="{ active: isTopModuleItemActive(item) }"
                @click="navigate"
              >
                {{ item.label }}
              </a>
            </router-link>
          </nav>
          <select
            v-if="isMobileViewport && moduleHeaderTabs.length"
            class="module-tab-select"
            :value="mobileHeaderTabValue"
            aria-label="Switch section view"
            @change="onMobileModuleTabChange"
          >
            <option
              v-for="tab in moduleHeaderTabs"
              :key="tab.id"
              :value="tab.id"
            >
              {{ tab.label }}{{ tab.count > 0 ? ` (${tab.count})` : '' }}
            </option>
          </select>
          <nav
            v-if="!isDashboardHome && (pageHeaderTabs.length || moduleHeaderTabs.length)"
            class="module-tabs-nav module-tabs-nav--sub"
            :class="{ 'module-tabs-nav--hide-on-mobile': isMobileViewport }"
            aria-label="Section navigation"
          >
            <!-- Tabs published by the current page (e.g. profile / agent details) -->
            <template v-if="pageHeaderTabs.length">
              <button
                v-for="tab in pageHeaderTabs"
                :key="'page-' + tab.id"
                type="button"
                class="module-tab-btn"
                :class="{ active: activePageHeaderTab === tab.id }"
                @click="selectPageHeaderTab(tab.id)"
              >
                {{ tab.label }}
                <span v-if="tab.count > 0" class="module-tab-count">{{ tab.count }}</span>
              </button>
            </template>
            <template v-else>
            <template v-for="tab in moduleHeaderTabs" :key="tab.id">
              <button
                v-if="tab.type === 'event'"
                type="button"
                class="module-tab-btn"
                :class="{ active: activeKanbanTab === tab.id }"
                @click="setActiveKanbanTab(tab.id)"
              >
                {{ tab.label }}
                <span v-if="tab.count > 0" class="module-tab-count">{{ tab.count }}</span>
              </button>
              <button
                v-else-if="tab.type === 'deal-type'"
                type="button"
                class="module-tab-btn"
                :class="{ active: activeDealType === tab.id }"
                @click="setActiveDealType(tab.id)"
              >
                {{ tab.label }}
                <span v-if="tab.count > 0" class="module-tab-count">{{ tab.count }}</span>
              </button>
              <button
                v-else-if="tab.type === 'marketing-tab'"
                type="button"
                class="module-tab-btn"
                :class="{ active: activeMarketingTab === tab.id }"
                @click="setActiveMarketingTab(tab.id)"
              >
                {{ tab.label }}
              </button>
              <button
                v-else-if="tab.type === 'compare'"
                type="button"
                class="module-tab-btn"
                data-tour="property-compare-open"
                @click="openPropertyCompare"
              >
                {{ tab.label }}
              </button>
              <router-link
                v-else
                :to="tab.path"
                custom
                v-slot="{ navigate, href }"
              >
                <a
                  :href="href"
                  class="module-tab-btn"
                  :class="{ active: isModuleTabActive(tab) }"
                  @click="navigate"
                >
                  {{ tab.label }}
                  <span v-if="tab.count > 0" class="module-tab-count">{{ tab.count }}</span>
                </a>
              </router-link>
            </template>
            </template>
          </nav>
          <!-- Deals Kanban/List switch lives on the deals board head (like leads). -->
        </div>
      </div>

      <div
        v-if="birthdayBannerVisible"
        class="navbar-birthday-greeting"
        aria-hidden="true"
      >
        <span class="navbar-birthday-greeting__emoji" aria-hidden="true">🎉</span>
        <span class="navbar-birthday-greeting__text">
          <span class="navbar-birthday-greeting__title">{{ birthdayBannerTitle }}</span>
          <span class="navbar-birthday-greeting__sub">{{ brandBirthdaySub }}</span>
        </span>
      </div>

      <div class="navbar-header-right" :class="{ 'navbar-header-right--icons': isKanbanRoute }">
        <UaeNationalDayBadge />
        <BranchViewSwitch v-if="isDashboardHome" class="navbar-branch-view navbar-branch-view--right" />
        <OiaSmartSearchLaunch
          v-if="isDashboardHome"
          placeholder="Search"
          class="oia-smart-search-nav"
        />
        <!-- ========== KANBAN SEARCH & CREATE BUTTON (تظهر فقط في صفحة الكانبان) ========== -->
      <template v-if="isKanbanRoute">
              <!-- في navbar-header-right، استبدلي الـ kanban-search-wrapper بالكود ده -->
        <div class="search-area-column d-flex flex-column align-items-end position-relative" ref="searchDropdownAnchorRef" v-if="isKanbanRoute">
            <div
                class="search-wrapper d-flex align-items-center"
                :class="{
                    'search-wrapper-expanded': hasAnySearchCriteria,
                    'search-wrapper-has-selection': hasAnySearchCriteria,
                    'search-wrapper-tall': searchInputFocused
                }"
                @click="canUseLeadSearchModal && openSearchModal()"
            >
                <!-- <button
                    type="button"
                    class="search-icon-btn"
                    aria-label="Open search filters"
                    @click.stop="openSearchModal"
                >
                    <iconify-icon icon="lucide:search" />
                </button> -->
                <div
                    v-if="resolvedActiveFilters.length"
                    class="search-filters-pills d-flex align-items-center"
                    @click.stop
                >
                    <div
                        v-for="f in visibleFilterPillsResolved"
                        :key="f.id"
                        class="search-tag d-flex align-items-center gap-2"
                    >
                        <span>{{ f.label }}: {{ f.value }}</span>
                        <iconify-icon icon="lucide:x" class="close-tag-icon" @click.stop="removeFilter(f)" />
                    </div>
                    <div
                        v-if="moreFiltersCountResolved > 0"
                        class="search-tag search-tag-more d-flex align-items-center gap-2"
                    >
                        <span class="search-tag-more-text" @click.stop="showSearchModal = true">+{{ moreFiltersCountResolved }} more</span>
                    </div>
                </div>
                <div
                    class="search-input-container d-flex align-items-center"
                    :class="{ 'search-input-container-tall': searchInputFocused }"
                    @click.stop="canUseLeadSearchModal && openSearchModal()"
                >
                    <b-form-input
                        :placeholder="searchInputPlaceholder"
                        :model-value="searchInputDisplay"
                        class="search-input"
                        :class="{ 'search-input--has-selection': hasAnySearchCriteria, 'search-input--loading': isSearchLoading }"
                        :readonly="!!resolvedActiveFilters.length"
                        :disabled="isAnyModalOpen"
                        @update:model-value="onSearchInputUpdate"
                        @focus="onSearchFocus"
                        @blur="onSearchBlur"
                        @click.stop="canUseLeadSearchModal && openSearchModal()"
                    />
                    <span
                        v-if="isSearchLoading"
                        class="search-input-spinner"
                        role="status"
                        aria-label="Searching"
                    />
                </div>
                <button
                    v-if="canUseLeadSearchModal"
                    type="button"
                    class="search-filter-btn"
                    title="Advanced search"
                    aria-label="Add filter"
                    @mousedown.prevent.stop="openSearchModal"
                    @click.prevent.stop="openSearchModal"
                >
                    <iconify-icon icon="lucide:list-filter" />
                </button>
                <button
                    v-if="hasAnySearchCriteria"
                    type="button"
                    class="search-clear-btn"
                    aria-label="Clear search"
                    @click.stop="clearSearchFilter"
                >
                    <iconify-icon icon="lucide:x" />
                </button>
            </div>
            <Teleport to="body">
                <div
                    v-if="searchModalMounted && !isMobileViewport"
                    v-show="showSearchModal"
                    ref="searchDropdownPanelRef"
                    class="lead-search-dropdown-outer lead-search-dropdown-outer--teleport"
                    :style="searchDropdownStyle"
                    @mousedown.stop
                    @click.stop
                >
                    <DealSearchModal
                        v-if="activeKanbanTab === 'deals'"
                        :model-value="showSearchModal"
                        :as-dropdown="true"
                        :current-query="lastQuery"
                        :deal-type="kanbanDealType"
                        @update:model-value="onSearchModalModelUpdate"
                        @search="onDealSearch"
                    />
                    <LeadSearchModal
                        v-else
                        :model-value="showSearchModal"
                        :as-dropdown="true"
                        :initial-active-pill="activeFilter?.id"
                        :has-active-filters="(activeFilters && activeFilters.length) > 0"
                        :current-query="lastQuery"
                        @update:model-value="onSearchModalModelUpdate"
                        @search="onLeadSearch"
                    />
                </div>
            </Teleport>
        </div>

        <!-- Desktop Duplicates / Blacklisted toggles live in the board's filter bar (FLAGS group). -->

        <!-- Create New Button -->
        <button
            v-if="isLeadRoute && activeKanbanTab !== 'lead-pool' && !isAccountant"
            type="button"
            class="btn-create-new btn-primary d-flex align-items-center"
            @click="handleKanbanCreateNew"
        >
            <span class="btn-create-new-text">Create New</span>
            <iconify-icon icon="lucide:plus" width="18" height="18" class="btn-create-new-icon flex-shrink-0" aria-hidden="true"></iconify-icon>
        </button>
          <button
              v-if="isCustomAdmin"
              type="button"
              aria-label="Settings"
              title="Settings"
              @click="openSettingsHub"
              class="action-icon-btn d-flex align-items-center justify-content-center radius-circle border"
              style="width: 34px; height: 34px;"
          >
              <iconify-icon icon="lucide:settings" class="text-lg font-weight-bold" style="font-size: 18px;" />
          </button>
      </template>
        <router-link
          v-if="showCreateListingButton"
          to="/property-form"
          class="btn btn-primary btn-sm create-property-btn navbar-create-listing d-flex align-items-center gap-1"
        >
          <i class="ri-add-line"></i>
          <span class="d-none d-sm-inline">Create Listing</span>
        </router-link>
        <button
          v-if="isDashboardHome && isCustomAdmin"
          type="button"
          class="action-icon-btn d-flex align-items-center justify-content-center radius-circle border navbar-settings-btn"
          aria-label="Settings System"
          @click="openSettingsHub"
        >
          <iconify-icon icon="lucide:settings" style="font-size: 18px;" />
        </button>
        <OwnerPulseButton />
        <SystemOverviewLangToggle />
        <MobilePushToggle compact />
        <NotificationBell 
          ref="notificationBell"
          :sound-enabled="soundEnabled"
          :browser-notifications-enabled="browserNotificationsEnabled"
          @toggle="handleNotificationToggle"
        />
        <div class="profile-trigger-wrap" ref="profileDropdown">
          <button 
            class="profile-avatar-btn rounded-circle" 
            type="button"
            @click.stop="openProfilePanel"
          >
            <img 
              v-if="user && user.avatar" 
              :src="user.avatar" 
              alt="User Avatar" 
              class="navbar-profile-img object-fit-cover rounded-circle"
            >
            <img 
              v-else 
              :src="userPlaceholder" 
              alt="User Avatar" 
              class="navbar-profile-img object-fit-cover rounded-circle"
            >
          </button>
        </div>
      </div>
      </template>

      <!-- BIG Profile Details modal (like the picture) -->
      <Teleport to="body">
            <Transition name="profile-panel">
              <div v-if="isProfilePanelOpen" class="profile-panel-backdrop" @click="closeProfilePanel">
                <div ref="profilePanel" class="profile-panel" @click.stop>
                  <header class="profile-panel-header">
                    <h2 class="profile-panel-title">Profile Details</h2>
                    <button type="button" class="profile-panel-close" @click="closeProfilePanel" aria-label="Close">
                      <iconify-icon icon="lucide:x" class="icon"></iconify-icon>
                    </button>
                  </header>

                  <div class="profile-panel-body">
                    <div v-if="profileLoading" class="profile-panel-loading">
                      <span class="profile-panel-spinner"></span>
                      <span>Loading...</span>
                    </div>
                    <template v-else>
                    <div class="profile-summary-card">
                      <div class="profile-summary-left">
                        <div class="profile-avatar-wrap">
                          <img v-if="user && user.avatar" :src="user.avatar" alt="Avatar" class="profile-summary-avatar" width="56" height="56">
                          <img v-else :src="userPlaceholder" alt="Avatar" class="profile-summary-avatar" width="56" height="56">
                          <label class="profile-avatar-camera">
                            <input
                              ref="avatarInput"
                              type="file"
                              accept="image/*"
                              class="profile-avatar-file-input"
                              @change="onAvatarChange"
                            >
                            <iconify-icon icon="solar:camera-outline" class="icon"></iconify-icon>
                          </label>
                        </div>
                        <div class="profile-summary-info">
                          <h6 class="profile-summary-name">{{ user ? user.name : 'User' }}</h6>
                          <p class="profile-summary-email">{{ user && user.email ? user.email : '—' }}</p>
                          <p class="profile-summary-role" v-if="!isShowOnlyListing">{{ user && user.role_name ? user.role_name : 'User' }}</p>
                        </div>
                      </div>
                      <div class="profile-summary-right">
                        <div class="profile-status-row">
                          <span class="profile-status-dot" :class="user && user.status === 'active' ? 'status-online' : 'status-offline'"></span>
                          <span class="profile-status-text">{{ user && user.status === 'active' ? 'Online' : 'Offline' }}</span>
                          <button type="button" class="profile-more-btn" aria-label="Options">
                            <iconify-icon icon="lucide:more-vertical" class="icon"></iconify-icon>
                          </button>
                        </div>
                        <p class="profile-last-active">Last Active : {{ lastActiveText }}</p>
                      </div>
                    </div>

                    <section class="profile-section profile-section-contact">
                      <div class="profile-section-head">
                        <h4 class="profile-section-title">Contact Information</h4>
                        <template v-if="!isPersonalInfoEditing">
                          <button type="button" class="profile-edit-icon" aria-label="Edit" @click="startPersonalInfoEdit">
                            <iconify-icon icon="lucide:pencil" class="icon"></iconify-icon>
                          </button>
                        </template>
                        <div v-else class="profile-contact-actions">
                          <button type="button" class="profile-contact-btn profile-contact-cancel" @click="cancelPersonalInfoEdit">Cancel</button>
                          <button type="button" class="profile-contact-btn profile-contact-save" @click="savePersonalInfoEdit">Save</button>
                        </div>
                      </div>
                      <div class="profile-contact-grid profile-contact-two-cols">
                        <div class="profile-contact-item">
                          <span class="profile-contact-label">First Name</span>
                          <input
                            v-if="isPersonalInfoEditing"
                            v-model="personalInfoEdit.first_name"
                            type="text"
                            class="profile-contact-input"
                            placeholder="First Name"
                          >
                          <span v-else class="profile-contact-value">{{ firstName }}</span>
                        </div>
                        <div class="profile-contact-item" v-if="!isShowOnlyListing">
                          <span class="profile-contact-label">Departments</span>
                          <span class="profile-contact-value profile-contact-readonly">{{ (user && (user.position || user.role_name)) || '—' }}</span>
                        </div>
                        <div class="profile-contact-item">
                          <span class="profile-contact-label">Last Name</span>
                          <input
                            v-if="isPersonalInfoEditing"
                            v-model="personalInfoEdit.last_name"
                            type="text"
                            class="profile-contact-input"
                            placeholder="Last Name"
                          >
                          <span v-else class="profile-contact-value">{{ lastName }}</span>
                        </div>
                        <div class="profile-contact-item">
                          <span class="profile-contact-label">Notification Language</span>
                          <span class="profile-contact-value profile-contact-readonly">{{ notificationLanguage }}</span>
                        </div>
                        <div class="profile-contact-item">
                          <span class="profile-contact-label">Email</span>
                          <input
                            v-if="isPersonalInfoEditing"
                            v-model="personalInfoEdit.email"
                            type="email"
                            class="profile-contact-input"
                            placeholder="Email"
                          >
                          <span v-else class="profile-contact-value">{{ user && user.email ? user.email : '—' }}</span>
                        </div>
                        <div class="profile-contact-item">
                          <span class="profile-contact-label">Phone Number</span>
                          <input
                            v-if="isPersonalInfoEditing"
                            v-model="personalInfoEdit.phone"
                            type="tel"
                            class="profile-contact-input"
                            placeholder="Phone Number"
                          >
                          <span v-else class="profile-contact-value">{{ user && user.phone ? user.phone : '—' }}</span>
                        </div>
                        <div class="profile-contact-item" v-if="!isShowOnlyListing">
                          <span class="profile-contact-label">Report To</span>
                          <span class="profile-contact-value profile-contact-readonly">{{ (user && (user.reports_to?.name || user.parent_name)) || '—' }}</span>
                        </div>
                        <!-- Manager: nearest user above with the manager role (GET /users/{id}). -->
                        <div class="profile-contact-item" v-if="!isShowOnlyListing">
                          <span class="profile-contact-label">Manager</span>
                          <span class="profile-contact-value profile-contact-readonly">{{ (user && user.manager?.name) || '—' }}</span>
                        </div>
                        <div class="profile-contact-item" v-if="!isShowOnlyListing">
                          <span class="profile-contact-label">Branch</span>
                          <span class="profile-contact-value profile-contact-readonly">{{ userBranchName }}</span>
                        </div>
                      </div>
                    </section>
                    <section class="profile-section profile-section-team" v-if="!isShowOnlyListing">
                      <div class="profile-section-head">
                        <h4 class="profile-section-title">Your Team</h4>
                        <span class="profile-section-badge"># TEAM</span>
                      </div>
                      <div class="profile-team-grid">
                        <div
                          v-for="member in visibleTeamMembers"
                          :key="member.id"
                          class="profile-team-card profile-team-pill"
                        >
                          <div class="profile-team-avatar-wrap">
                            <img v-if="member.avatar" :src="member.avatar" :alt="member.name" class="profile-team-avatar" width="44" height="44">
                            <span v-else class="profile-team-agent-icon">
                              <iconify-icon icon="lucide:user-round" class="icon"></iconify-icon>
                            </span>
                            <span
                              class="profile-team-status-dot"
                              :class="member.status === 'away' ? 'status-away' : member.online ? 'status-online' : 'status-offline'"
                            ></span>
                          </div>
                          <div class="profile-team-info">
                            <span class="profile-team-name">{{ teamMemberDisplayName(member) }}</span>
                            <span class="profile-team-role">{{ member.position || member.role_name || member.role || '—' }}</span>
                          </div>
                        </div>
                      </div>
                      <div v-if="teamMembersTotal > teamPageSize" class="profile-team-see-more-wrap">
                        <button
                          v-if="hasMoreTeamMembers"
                          type="button"
                          class="profile-show-all-team profile-see-more-btn"
                          :disabled="teamLoadingMore"
                          @click="loadMoreTeamMembers"
                        >
                          {{ teamLoadingMore ? 'Loading...' : 'Show All Team' }}
                        </button>
                      </div>
                      <p v-if="teamMembersList.length === 0 && !profileLoading" class="profile-team-empty">No team members under you.</p>
                    </section>

                    <div class="profile-quick-menu">
                      <button type="button" class="profile-quick-menu-item" @click="openThemeModal">
                        <iconify-icon icon="lucide:palette" class="profile-quick-menu-icon" />
                        <span class="profile-quick-menu-label">Visual theme</span>
                        <iconify-icon icon="lucide:chevron-right" class="profile-quick-menu-chevron" />
                      </button>
                      <router-link
                        v-if="!isShowOnlyListing"
                        to="/view-profile"
                        class="profile-quick-menu-item"
                        @click="closeProfilePanel"
                      >
                        <iconify-icon icon="solar:user-linear" class="profile-quick-menu-icon" />
                        <span class="profile-quick-menu-label">My profile</span>
                        <iconify-icon icon="lucide:chevron-right" class="profile-quick-menu-chevron" />
                      </router-link>
                      <button v-if="qrCardEnabled" type="button" class="profile-quick-menu-item" @click="openMyQrCard">
                        <iconify-icon icon="lucide:qr-code" class="profile-quick-menu-icon" />
                        <span class="profile-quick-menu-label">Scan QR</span>
                        <iconify-icon icon="lucide:chevron-right" class="profile-quick-menu-chevron" />
                      </button>
                      <button type="button" class="profile-quick-menu-item profile-quick-menu-item--logout" @click="logout">
                        <iconify-icon icon="lucide:power" class="profile-quick-menu-icon" />
                        <span class="profile-quick-menu-label">Log out</span>
                        <iconify-icon icon="lucide:chevron-right" class="profile-quick-menu-chevron" />
                      </button>
                    </div>
                    </template>
                  </div>
                </div>
              </div>
            </Transition>
          </Teleport>

      <ProfileThemeModal v-model="showThemeModal" />

      <Teleport to="body">
        <div v-if="activeAnnouncementPopup" class="announcement-popup-overlay">
          <div class="announcement-popup">
            <div class="announcement-popup__icon"><iconify-icon icon="lucide:megaphone" /></div>
            <h6 class="announcement-popup__title">{{ activeAnnouncementPopup.title }}</h6>
            <p v-if="activeAnnouncementPopup.description" class="announcement-popup__desc">{{ activeAnnouncementPopup.description }}</p>
            <button type="button" class="announcement-popup__btn" :disabled="closingAnnouncementPopup" @click="closeAnnouncementPopup">
              {{ closingAnnouncementPopup ? 'Closing...' : 'Got it' }}
            </button>
          </div>
        </div>
      </Teleport>

      <Teleport to="body">
        <div v-if="activeBirthdayPopup" class="birthday-popup-overlay">
          <div class="birthday-popup">
            <div class="birthday-popup__emoji">🎉🎂🎈</div>
            <h6 class="birthday-popup__title">Happy Birthday!</h6>
            <p class="birthday-popup__desc">{{ activeBirthdayPopup.data?.message }}</p>
            <button type="button" class="birthday-popup__btn" :disabled="closingBirthdayPopup" @click="closeBirthdayPopup">
              {{ closingBirthdayPopup ? 'Closing...' : 'Thank you!' }}
            </button>
          </div>
        </div>
      </Teleport>

      <MyQrCardModal v-if="qrCardEnabled" v-model="myQrCardOpen" />
    </div>
  </div>
</template>

<script setup>
import { useSidebar, resetSidebarLayout } from '@/composables/useSidebar.js';
import OiaSmartSearchLaunch from '@/components/search/OiaSmartSearchLaunch.vue';
import { ref, onMounted, computed, onUnmounted, watch, nextTick, getCurrentInstance, defineAsyncComponent } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { canUsePropertyCompare, startPropertyCompare } from '@/composables/propertyCompareSelection';
import {
  buildHeaderTabs,
  buildTopModuleNav,
  isTabActive,
  KANBAN_ACTIVE_TAB_KEY,
  DEAL_TYPE_KEY,
  MARKETING_TAB_KEY,
  MARKETING_TAB_IDS,
  CRM_PREFIXES,
  CRM_SECTIONS,
  resolveCrmSection,
  rememberCrmSection,
} from '@/composables/useLayoutNavigation.js';
import { useLayoutActiveState } from '@/composables/useLayoutActiveState.js';
import { useTheme } from '@/composables/useTheme.js';
import { useBrand, brandEmailSuffix } from '@/composables/useBrand.js';
import MyQrCardModal from '@/components/qr-card/MyQrCardModal.vue';
import { useQrCardStatus } from '@/composables/useQrCardStatus.js';
import BranchViewSwitch from './BranchViewSwitch.vue';
import { useMobileNavigation } from '@/composables/useMobileNavigation.js';
import { setBirthdayBackgroundActive, useBirthdayCelebrationBanner } from '@/composables/useBirthdayCelebrationBanner.js';
import UaeNationalDayBadge from '@/components/layout/UaeNationalDayBadge.vue';
import { useSidebarCounts } from '@/composables/useSidebarCounts.js';
import { usePageHeaderTabs, selectPageHeaderTab } from '@/composables/usePageHeaderTabs.js';
import NotificationBell from '@/components/NotificationBell.vue';
import OwnerPulseButton from '@/components/owner-pulse/OwnerPulseButton.vue';
import MobilePushToggle from '@/components/layout/MobilePushToggle.vue';
import ProfileThemeModal from '@/components/shared/ProfileThemeModal.vue';
import SystemOverviewLangToggle from '@/components/system-overview/SystemOverviewLangToggle.vue';
import userAvatarPlaceholder from '@/assets/images/users/user1.png';
const DealSearchModal = defineAsyncComponent(() => import('@/components/kanban/deals/DealSearchModal.vue'));
const LeadSearchModal = defineAsyncComponent(() => import('@/components/kanban/leadList/LeadSearchModal.vue'));
import { getAnnouncement } from '@/services/announcementsApi';
import {
  subscribeUnreadAnnouncements,
  subscribeTodaysBirthdays,
  getCachedTodaysBirthdays,
} from '@/composables/useShellPolling';
const { isMobileOpen, openMobileSidebar } = useSidebar();
const { isMobileViewport, toggleMobileMenu } = useMobileNavigation();
import api, { clearAuthToken, getApiBaseUrl } from '@/plugins/axios';
import Swal from 'sweetalert2';
import { BFormInput } from 'bootstrap-vue-3';
const userPlaceholder = userAvatarPlaceholder;
const { theme, toggleTheme } = useTheme();
const { copy: brandCopy } = useBrand();
const brandBirthdaySub = brandCopy.birthday_sub || 'Warm wishes from Oia Properties';
const { birthdayBannerVisible, birthdayBannerTitle } = useBirthdayCelebrationBanner();
const router = useRouter();
const route = useRoute();

function goBack() {
  router.back();
}

function goBackToListings() {
  // Always the real All Listing page — never the cached/remembered last-visited
  // listings path.
  router.push('/alllisting');
}

function goBackToAgentsList() {
  router.push('/users');
}

const isPropertyDetailRoute = computed(
  () => route.path.startsWith('/property-details/'),
);

const isAgentDetailRoute = computed(
  () => /^\/users\/\d+$/.test(route.path),
);

const isProjectsRoute = computed(() => {
  const path = route.path;
  return path === '/projects' || path.startsWith('/projects/') || path === '/add-projects';
});

const showMobileHeaderBack = computed(
  () => isPropertyDetailRoute.value || isAgentDetailRoute.value,
);

const mobileDetailTitle = computed(() => {
  if (isPropertyDetailRoute.value) return 'Property';
  if (isAgentDetailRoute.value) return 'Agent';
  return '';
});

const mobileHeaderBackLabel = computed(() => {
  if (isPropertyDetailRoute.value) return 'Back to listings';
  if (isAgentDetailRoute.value) return 'Back to agents list';
  return 'Go back';
});

function onMobileHeaderBack() {
  if (isPropertyDetailRoute.value) {
    goBackToListings();
    return;
  }
  if (isAgentDetailRoute.value) {
    goBackToAgentsList();
    return;
  }
  router.back();
}

const {
  isDashboardHome,
  activeLayoutModule,
  activeCrmSection,
  isTopModuleItemActive,
} = useLayoutActiveState();
const { proxy } = getCurrentInstance();
const user = ref(null);

// kanban_deal.vue re-checked Lead Pool access (Lead Pool Settings page) → refresh the tabs.
function onLeadPoolAccessChanged(event) {
  if (!user.value || typeof event?.detail !== 'boolean') return;
  user.value = { ...user.value, lead_pool_enabled: event.detail };
}

const isAdmin = computed(() => {
  if (!user.value) return false;
  return (
    user.value.roles?.includes('super_admin') ||
    user.value.roles?.includes('admin') ||
    proxy?.$hasPermission?.('admin')
  );
});

const isSuperAdmin = computed(() => user.value?.roles?.includes('super_admin') ?? false);
const isHr = computed(() => user.value?.roles?.includes('hr') ?? false);
// accountant: Converted-stage leads only — no Lead Pool, no lead creation.
const isAccountant = computed(() => user.value?.roles?.includes('accountant') ?? false);
const isCustomAdmin = computed(() => {
  if (!user.value) return false;
  const userId = Number(user.value.id);
  return (
    user.value.roles?.includes('super_admin') ||
    (user.value.roles?.includes('admin') && (userId === 30 || userId === 33))
  );
});

const isShowOnlyListingNav = computed(() => user.value?.roles?.includes('only show listings') ?? false);

const { counts: sidebarCounts, fetchCounts } = useSidebarCounts();
const { pageHeaderTabs, activePageHeaderTab } = usePageHeaderTabs();

const listingTabCounts = computed(() => {
  const counts = sidebarCounts.value || {};
  return {
    listings: counts.listings?.all || 0,
    myListings: counts.listings?.my || 0,
    requests: isAdmin.value
      ? (counts.orders?.all || 0)
      : (counts.requests?.all || 0),
    orders: counts.orders?.all || 0,
    viewings: 0,
  };
});

async function fetchListingTabCounts() {
  try {
    await fetchCounts();
  } catch {
    /* ignore */
  }
}

watch(
  () => activeCrmSection.value,
  (section) => {
    if (section === CRM_SECTIONS.LISTINGS) {
      fetchListingTabCounts();
    }
  },
);

const moduleHeaderTabs = computed(() => {
  if (isDashboardHome.value) return [];
  const ctx = {
    isAdmin: isAdmin.value,
    isSuperAdmin: isSuperAdmin.value,
    isCustomAdmin: isCustomAdmin.value,
    isShowOnlyListing: isShowOnlyListingNav.value,
    hasPermission: (p) => proxy?.$hasPermission?.(p) ?? true,
    listingTabCounts: listingTabCounts.value,
       user: user.value,
  };
  if (activeLayoutModule.value === 'crm') {
    const tabs = buildHeaderTabs('crm', ctx, activeCrmSection.value);
    // Mobile has no sidebar, so the section dropdown must offer All Listing for every
    // role that can see it in the sidebar (not only super admins).
    const canList = !proxy?.$hasPermission || proxy.$hasPermission('listings-list');
    if (
      isMobileViewport.value
      && activeCrmSection.value === CRM_SECTIONS.LISTINGS
      && !isShowOnlyListingNav.value
      && canList
      && !tabs.some((tab) => tab.path === '/alllisting')
    ) {
      tabs.unshift({
        id: 'all-listing',
        label: 'All Listing',
        type: 'route',
        path: '/alllisting',
        matchPaths: ['/alllisting'],
        count: listingTabCounts.value.listings || 0,
      });
    }
    return tabs;
  }
  return buildHeaderTabs(activeLayoutModule.value, ctx);
});

const showTopModuleNav = computed(() => isDashboardHome.value && !isMobileViewport.value);
const topModuleNavItems = computed(() => {
  void route.path;
  return buildTopModuleNav({
    isAdmin: isAdmin.value,
    isSuperAdmin: isSuperAdmin.value,
    isHr: isHr.value,
    isShowOnlyListing: isShowOnlyListingNav.value,
    userId: Number(user.value?.id) || 0,
    canAccessListings: isAdmin.value || isShowOnlyListingNav.value,
    hideListings: isAccountant.value,
    hasPermission: (p) => proxy?.$hasPermission?.(p) ?? true,
  });
});

function isModuleTabActive(tab) {
  return isTabActive(route.path, tab);
}

// إعدادات الإشعارات
const soundEnabled = ref(true);
const browserNotificationsEnabled = ref(true);

// computed property للتحقق من الصلاحيات وعرض الزر
const showCreateListingButton = computed(() => {
  if (activeCrmSection.value !== CRM_SECTIONS.LISTINGS) return false;
  if (isShowOnlyListingNav.value) return false;
  return !proxy?.$hasPermission || proxy.$hasPermission('listings-create');
});
// ========== KANBAN STATE ==========
const activeKanbanTab = ref('leads')
const activeDealType = ref('primary')
const dealsBoardView = ref('kanban')
const showKanbanSearchModal = ref(false)
const kanbanLastQuery = ref(null)
const kanbanDealType = ref('primary')
const kanbanActiveFiltersCount = ref(0)
const search = ref(null);
const activeFilters = ref([]);
const lastQuery = ref(null);
const activeFilter = ref(null);
const showSearchModal = ref(false);
const isMobileLeadSearchSheet = computed(() => isMobileViewport.value);
const searchInputFocused = ref(false);
const searchDropdownAnchorRef = ref(null);
const searchDropdownPanelRef = ref(null);
const searchDropdownStyle = ref({});
const searchDebounceTimer = ref(null);
// Live client filter runs immediately; this only gates the board API refetch.
// Sole text debounce for the navbar free-text path (300–400ms). Board fetch is immediate after.
const SEARCH_DEBOUNCE_MS = 400;
const suppressSearchWatcher = ref(false);
const isSearchLoading = ref(false);
const leadsRef = ref(null);
const dealsRef = ref(null);
const openSettingsHub = (section = null) => {
    closeSearchModal()
    const sectionId = typeof section === 'string' ? section : null
    const onKanban = route.path === '/kanban' || route.path === '/kanban_deal'
    if (!onKanban) {
        try {
            sessionStorage.setItem(
                'open_settings_hub',
                JSON.stringify({ section: sectionId })
            )
        } catch {
            /* ignore */
        }
        router.push('/kanban')
        return
    }
    window.dispatchEvent(
        new CustomEvent('kanban-open-settings', {
            detail: sectionId ? { section: sectionId } : {},
        })
    )
}
const defaultFilter = { id: 'leads-in-progress', label: 'Leads In Progress' }

let lastLeadSearchFingerprint = ''

function applySearchToApi() {
    const term = (search.value || '').trim()
    const digits = term.replace(/\D+/g, '')
    const isPhoneLike = digits.length >= 4 && /^[\d\s+\-()]+$/.test(term)
    const isEmailLike = term.includes('@')
    // Phase 1: do not hit the API for 1-char text (or tiny email fragments).
    // Empty term still clears / restores the normal board.
    if (term) {
        if (isPhoneLike) {
            // phone path — already gated at ≥4 digits
        } else if (isEmailLike) {
            if (term.length < 3) {
                isSearchLoading.value = false
                window.dispatchEvent(new CustomEvent('kanban-lead-search-loading', { detail: { loading: false } }))
                return
            }
        } else if (term.length < 2) {
            isSearchLoading.value = false
            window.dispatchEvent(new CustomEvent('kanban-lead-search-loading', { detail: { loading: false } }))
            return
        }
    }

    let query = null

    if (lastQuery.value && Object.keys(lastQuery.value).length) {
        query = { ...lastQuery.value }
        if (term) {
            query.search = term
        } else {
            delete query.search
        }
    } else if (term) {
        query = { search: term }
    }

    const payload = {
        query,
        activeFilters: activeFilters.value || [],
    }

    const routeKey = isDealRoute.value || activeKanbanTab.value === 'deals'
        ? 'deals'
        : (activeKanbanTab.value || 'leads')
    const fingerprint = JSON.stringify({ routeKey, query, filters: payload.activeFilters })
    // Debounce can fire twice with the same term (focus/blur) — skip duplicate board hits.
    // Always allow clears through so the board can restore instantly.
    const clearing = !query || !Object.keys(query).length
    if (!clearing && fingerprint === lastLeadSearchFingerprint && term) {
        return
    }
    lastLeadSearchFingerprint = fingerprint

    // Immediate feedback in the search box while the board fetches.
    if (!clearing) {
        isSearchLoading.value = true
    } else {
        isSearchLoading.value = false
        window.dispatchEvent(new CustomEvent('kanban-lead-live-filter', { detail: { search: '' } }))
    }
    
    if (isDealRoute.value || activeKanbanTab.value === 'deals') {
        window.dispatchEvent(new CustomEvent('kanban-deal-search', { detail: payload }))
    } else if (isLeadRoute.value || activeKanbanTab.value === 'leads' || activeKanbanTab.value === 'lead-pool') {
        window.dispatchEvent(new CustomEvent('kanban-lead-search', { detail: payload }))
    }
}

// Watch على search لتطبيق البحث مع debounce
watch(search, () => {
    if (suppressSearchWatcher.value) return
    // Instant: hide non-matching cards already on the board (no API wait).
    if (isLeadRoute.value || activeKanbanTab.value === 'leads' || activeKanbanTab.value === 'lead-pool') {
        window.dispatchEvent(new CustomEvent('kanban-lead-live-filter', {
            detail: { search: search.value || '' },
        }))
    }
    if (searchDebounceTimer.value) {
        clearTimeout(searchDebounceTimer.value)
        searchDebounceTimer.value = null
    }
    searchDebounceTimer.value = setTimeout(() => {
        searchDebounceTimer.value = null
        // User stopped typing in the navbar input — hide advanced popup.
        if (showSearchModal.value) {
            showSearchModal.value = false
        }
        applySearchToApi()
    }, SEARCH_DEBOUNCE_MS)
})

watch(activeKanbanTab, (newTab) => {
    // Reset search when tab changes so the previous tab's filter (typed text + pills + query)
    // doesn't bleed into the new tab. E.g. searching "John" in Lead Pool and switching to Leads
    // must NOT carry "John" over — Leads should load unfiltered.
    setSearchSilently('')
    activeFilters.value = []
    lastQuery.value = null
    activeFilter.value = null

    // Cancel any pending debounced applySearchToApi from the previous tab so it can't fire late
    // and re-apply the old search term to the new tab.
    if (searchDebounceTimer.value) {
        clearTimeout(searchDebounceTimer.value)
        searchDebounceTimer.value = null
    }

    // Tell the underlying boards to actively clear their applied query — clearing only the
    // navbar's local refs leaves leads.vue / LeadPool.vue still rendering filtered results
    // until the next user action. kanban listens for null payload and resets the active board.
    const clearPayload = { query: null, activeFilters: [] }
    if (newTab === 'deals') {
        window.dispatchEvent(new CustomEvent('kanban-deal-search', { detail: clearPayload }))
    } else if (newTab === 'leads' || newTab === 'lead-pool') {
        window.dispatchEvent(new CustomEvent('kanban-lead-search', { detail: clearPayload }))
    }
})
const isKanbanRoute = computed(() => {
  if (isDashboardHome.value) return false;
  return activeCrmSection.value === CRM_SECTIONS.LEAD || activeCrmSection.value === CRM_SECTIONS.DEAL;
});
const isLeadRoute = computed(() => activeCrmSection.value === CRM_SECTIONS.LEAD);
const isDealRoute = computed(() => activeCrmSection.value === CRM_SECTIONS.DEAL);
const isListingsCrmRoute = computed(() => activeCrmSection.value === CRM_SECTIONS.LISTINGS);
const showMobileCompactHeader = computed(() => isMobileViewport.value);

const mobileModuleLabel = computed(() => {
  const labels = {
    dashboard: 'Home',
    crm: 'CRM',
    hr: 'HR',
    marketing: 'Marketing',
    agents: 'Agents',
    listings: 'Listings',
    settings: 'Settings',
  };
  return labels[activeLayoutModule.value] ?? 'Menu';
});

const mobileHeaderTabValue = computed(() => {
  if (!moduleHeaderTabs.value.length) return '';
  if (isDealRoute.value) return activeDealType.value;
  if (isLeadRoute.value) return activeKanbanTab.value;
  if (activeLayoutModule.value === 'marketing') return activeMarketingTab.value;
  const active = moduleHeaderTabs.value.find((tab) => isModuleTabActive(tab));
  return active?.id ?? moduleHeaderTabs.value[0]?.id ?? '';
});

const kanbanSwitchOpen = ref(false);

const kanbanMobileTitle = computed(() => {
  if (isProjectsRoute.value) return 'Projects';
  if (isLeadRoute.value) {
    return activeKanbanTab.value === 'lead-pool' ? 'Lead Pool' : 'Leads';
  }
  const tab = moduleHeaderTabs.value.find((item) => item.id === mobileHeaderTabValue.value);
  return tab?.label || mobileModuleLabel.value;
});

const animatedMobileTitle = computed(() => (
  showMobileHeaderBack.value ? mobileDetailTitle.value : kanbanMobileTitle.value
));

const showLeadBoardHeader = computed(() => (
  isMobileViewport.value
  && isLeadRoute.value
  && !showMobileHeaderBack.value
  && activeKanbanTab.value !== 'lead-pool'
));

const leadBoardFirstName = computed(() => {
  const name = String(user.value?.name || '').trim();
  return name.split(/\s+/)[0] || 'Leads';
});

const leadBoardInitial = computed(() => leadBoardFirstName.value.slice(0, 1).toUpperCase() || 'L');

function kanbanSwitchIcon(tab) {
  if (tab?.id === 'lead-pool') return 'lucide:layers';
  if (tab?.id === 'leads' || tab?.id === 'list') return 'lucide:users';
  if (tab?.id === 'create') return 'lucide:user-plus';
  if (tab?.type === 'deal-type') return 'lucide:briefcase';
  if (tab?.icon) return tab.icon;
  return 'lucide:layout-grid';
}

function toggleKanbanSwitch() {
  kanbanSwitchOpen.value = !kanbanSwitchOpen.value;
}

function chooseKanbanSwitch(tab) {
  kanbanSwitchOpen.value = false;
  if (!tab?.id || tab.id === mobileHeaderTabValue.value) return;
  onMobileModuleTabChange({ target: { value: tab.id } });
}

// وظائف الكانبان
const setActiveKanbanTab = (tabId) => {
  activeKanbanTab.value = tabId
  localStorage.setItem(KANBAN_ACTIVE_TAB_KEY, tabId)
  window.dispatchEvent(new CustomEvent('kanban-tab-change', { detail: tabId }))
}

const setActiveDealType = (typeId) => {
  activeDealType.value = typeId
  localStorage.setItem(DEAL_TYPE_KEY, typeId)
  window.dispatchEvent(new CustomEvent('kanban-deal-type-change', { detail: typeId }))
}

function setDealsBoardView(view) {
  const next = view === 'list' ? 'list' : 'kanban'
  dealsBoardView.value = next
  window.dispatchEvent(new CustomEvent('kanban-deals-set-board-view', { detail: next }))
}

function onDealsBoardViewFromPage(event) {
  dealsBoardView.value = event?.detail === 'list' ? 'list' : 'kanban'
}

function loadStoredDealType() {
  const stored = localStorage.getItem(DEAL_TYPE_KEY)
  if (stored && ['primary', 'secondary', 'rental'].includes(stored)) {
    activeDealType.value = stored
  }
}

const onDealTypeChangeFromPage = (e) => {
  const next = e?.detail
  if (!next || activeDealType.value === next) return
  activeDealType.value = next
}

// ========== MARKETING TABS (Production / Design / Content / Calendar / Analytics) ==========
function readStoredMarketingTab() {
  try {
    const stored = localStorage.getItem(MARKETING_TAB_KEY)
    if (stored && MARKETING_TAB_IDS.includes(stored)) return stored
  } catch {
    /* ignore */
  }
  return 'production'
}

const activeMarketingTab = ref(readStoredMarketingTab())

const setActiveMarketingTab = (tabId) => {
  activeMarketingTab.value = tabId
  try {
    localStorage.setItem(MARKETING_TAB_KEY, tabId)
  } catch {
    /* ignore */
  }
  window.dispatchEvent(new CustomEvent('marketing-tab-change', { detail: tabId }))
}

const onMarketingTabChangeFromPage = (e) => {
  const next = e?.detail
  if (next && MARKETING_TAB_IDS.includes(next)) activeMarketingTab.value = next
}

// Sync from kanban_deal.vue when its activeTab changes (route-forced or in-page tab switch).
// Without this, the navbar's activeKanbanTab drifts and applySearchToApi dispatches the wrong
// event (e.g. kanban-lead-search while viewing the Deals board), so filters appear inert.
const onKanbanTabChangeFromPage = (e) => {
  const next = e?.detail
  if (!next || activeKanbanTab.value === next) return
  activeKanbanTab.value = next
}

const openKanbanSearch = () => {
  showKanbanSearchModal.value = true
}

const closeKanbanSearch = () => {
  showKanbanSearchModal.value = false
}

const handleKanbanCreateNew = () => {
  // Leads can't be created in the Lead Pool (button is hidden there too).
  if (activeKanbanTab.value === 'lead-pool') return
  // Don't leave the search popup floating (z-index 15000) on top of the create modal
  // that's about to open — it would keep intercepting clicks/keystrokes meant for it.
  closeSearchModal()
  window.dispatchEvent(new CustomEvent('kanban-create-new', { detail: activeKanbanTab.value }))
}

const onKanbanLeadSearch = (payload) => {
  kanbanLastQuery.value = payload?.query || null
  kanbanActiveFiltersCount.value = payload?.activeFilters?.length || 0
  showKanbanSearchModal.value = false
  window.dispatchEvent(new CustomEvent('kanban-lead-search', { detail: payload }))
}

const onKanbanDealSearch = (payload) => {
  kanbanLastQuery.value = payload?.query || null
  kanbanActiveFiltersCount.value = payload?.activeFilters?.length || 0
  showKanbanSearchModal.value = false
  window.dispatchEvent(new CustomEvent('kanban-deal-search', { detail: payload }))
}

const loadStoredKanbanTab = () => {
  const stored = localStorage.getItem(KANBAN_ACTIVE_TAB_KEY)
  if (stored && moduleHeaderTabs.value.some((t) => t.id === stored && t.type === 'event')) {
    activeKanbanTab.value = stored
  }
}

function isCrmRoute(path) {
  return CRM_PREFIXES.some((prefix) => path === prefix || path.startsWith(`${prefix}/`))
}

function restoreCrmSectionFromStorage() {
  const section = resolveCrmSection(route.path)
  if (section) rememberCrmSection(section)

  if (section === CRM_SECTIONS.DEAL) {
    loadStoredDealType()
    activeKanbanTab.value = 'deals'
    nextTick(() => {
      window.dispatchEvent(new CustomEvent('kanban-tab-change', { detail: 'deals' }))
      window.dispatchEvent(new CustomEvent('kanban-deal-type-change', { detail: activeDealType.value }))
    })
    return
  }

  if (section === CRM_SECTIONS.LEAD) {
    loadStoredKanbanTab()
    if (!['leads', 'lead-pool'].includes(activeKanbanTab.value)) {
      activeKanbanTab.value = 'leads'
    }
    nextTick(() => {
      window.dispatchEvent(new CustomEvent('kanban-tab-change', { detail: activeKanbanTab.value }))
    })
  }
}
// Search computed properties
const searchInputPlaceholder = computed(() => {
    if (isDealRoute.value || activeKanbanTab.value === 'deals') {
        return 'Search deals, client, phone…';
    }
    return isMobileViewport.value ? 'Search Leads' : 'Search Leads';
});

const visibleFilterPills = computed(() => {
    const list = activeFilters.value || [];
    return list.slice(0, 2);
});

const moreFiltersCount = computed(() => {
    const n = (activeFilters.value || []).length - 2;
    return n > 0 ? n : 0;
});

const QUERY_FILTER_LABELS = {
    lead_name: 'Lead Name',
    first_name: 'Client Name',
    email: 'Email',
    work_phone: 'Phone',
    search: 'Search',
    responsible_person_id: 'Responsible Person',
    inactive_person_id: 'Inactive Sales',
    added_by: 'Created By',
    modified_by: 'Modified By',
    team_id: 'Team',
    lead_branch_source: 'Lead Branch Source',
    integration_id: 'Campaign ID',
    country_code: 'Country Code',
    source: 'Source',
    interaction_result: 'Call Result',
    status_lead: 'Quality Status',
    stage_id: 'Stage',
    lead_type: 'Lead Type',
    property_status: 'Property Status',
    area_id: 'Location',
    property_type_id: 'Property Type',
    purpose_buying: 'Purpose',
    bedrooms: 'Bedrooms',
};

function formatNavbarFilterValue(key, query) {
    if (key === 'created_from' || key === 'created_at') {
        if (query.created_from && query.created_to && query.created_from !== query.created_to) {
            return `${query.created_from} to ${query.created_to}`;
        }
        return query.created_from || query.created_to || query.created_at || '';
    }
    if (key === 'assigned_from' || key === 'assigned_at') {
        if (query.assigned_from && query.assigned_to && query.assigned_from !== query.assigned_to) {
            return `${query.assigned_from} to ${query.assigned_to}`;
        }
        return query.assigned_from || query.assigned_to || query.assigned_at || '';
    }
    if (key === 'modified_from' || key === 'modified_at') {
        if (query.modified_from && query.modified_to && query.modified_from !== query.modified_to) {
            return `${query.modified_from} to ${query.modified_to}`;
        }
        return query.modified_from || query.modified_to || query.modified_at || '';
    }
    if (key === 'office_branch') {
        const v = query.office_branch;
        return Array.isArray(v) ? v.join(', ') : String(v ?? '');
    }
    if (key === 'budget_from' || key === 'budget_to') {
        const from = query.budget_from;
        const to = query.budget_to;
        if (from && to) return `${from} - ${to}`;
        if (from) return `From ${from}`;
        if (to) return `To ${to}`;
        return '';
    }
    const v = query[key];
    if (v == null || v === '') return '';
    return Array.isArray(v) ? v.join(', ') : String(v);
}

function buildNavbarFiltersFromQuery(query) {
    if (!query || typeof query !== 'object') return [];
    const filters = [];
    const seen = new Set();

    const add = (id, queryKey, label, value) => {
        const text = value != null ? String(value).trim() : '';
        if (!text || seen.has(id)) return;
        seen.add(id);
        filters.push({ id, queryKey, label, value: text });
    };

    Object.keys(QUERY_FILTER_LABELS).forEach((key) => {
        if (query[key] !== undefined && query[key] !== '' && query[key] !== null) {
            add(key, key, QUERY_FILTER_LABELS[key], formatNavbarFilterValue(key, query));
        }
    });

    if (query.created_from || query.created_to || query.created_at) {
        add(
            'created_on',
            'created_at',
            'Created On',
            formatNavbarFilterValue('created_from', query) || formatNavbarFilterValue('created_at', query),
        );
    }
    if (query.assigned_from || query.assigned_to || query.assigned_at) {
        add(
            'assigned_on',
            'assigned_at',
            'Assign On',
            formatNavbarFilterValue('assigned_from', query) || formatNavbarFilterValue('assigned_at', query),
        );
    }
    if (query.modified_from || query.modified_to || query.modified_at) {
        add(
            'modified_on',
            'modified_at',
            'Modified On',
            formatNavbarFilterValue('modified_from', query) || formatNavbarFilterValue('modified_at', query),
        );
    }
    if (query.budget_from || query.budget_to) {
        add('budget_from', 'budget_from', 'Budget', formatNavbarFilterValue('budget_from', query));
    }

    return filters;
}

const resolvedActiveFilters = computed(() => {
    const fromState = activeFilters.value || [];
    if (fromState.length) return fromState;
    return buildNavbarFiltersFromQuery(lastQuery.value);
});

const visibleFilterPillsResolved = computed(() => resolvedActiveFilters.value.slice(0, 2));

const moreFiltersCountResolved = computed(() => {
    const n = resolvedActiveFilters.value.length - 2;
    return n > 0 ? n : 0;
});

const searchBarDisplayValue = computed(() => {
    const filters = resolvedActiveFilters.value;
    if (filters.length) {
        const parts = filters.map((f) => `${f.label}: ${f.value}`);
        if (parts.length <= 2) return parts.join(' · ');
        return `${parts.slice(0, 2).join(' · ')} +${parts.length - 2} more`;
    }
    const term = search.value != null ? String(search.value).trim() : '';
    if (term) return term;
    const qTerm = lastQuery.value?.search;
    if (qTerm != null && String(qTerm).trim()) return String(qTerm).trim();
    return '';
});

const searchInputDisplay = computed(() => searchBarDisplayValue.value || (search.value ?? ''));

const hasAnySearchCriteria = computed(() => {
    const hasTextSearch = search.value != null && String(search.value).trim() !== '';
    const hasPills = resolvedActiveFilters.value.length > 0;
    const hasQuery = !!(lastQuery.value && Object.keys(lastQuery.value).length);
    return hasTextSearch || hasPills || hasQuery;
});

// Lead Pool: the advanced search popup is for super_admin / admin / branch_admin only — by
// role, so a manager / team_lead holding the generic 'admin' permission still gets text
// search only. Branch admins search within their own branch (the server scopes the pool).
const canUseLeadSearchModal = computed(() => {
    if (activeKanbanTab.value !== 'lead-pool') return true;
    const roles = user.value?.roles || [];
    return roles.includes('super_admin') || roles.includes('admin') || roles.includes('branch_admin');
});

// Switching to the Lead Pool while the popup is open (opened on the Leads tab) — close it
// for users who can't use it there.
watch(canUseLeadSearchModal, (allowed) => {
    if (!allowed && showSearchModal.value) {
        closeSearchModal();
    }
});

function onSearchInputUpdate(val) {
    if (resolvedActiveFilters.value.length) {
        clearSearchFilter();
    }
    // Keep the advanced popup open while typing in the navbar input.
    // Free-text search still applies via the debounced watch(search).
    search.value = val == null ? '' : String(val);
}

// Search functions (same as Kanban)
const dropLinkedQueryKeys = (query, queryKey) => {
    if (!query || !queryKey) return;
    delete query[queryKey];

    if (queryKey === 'created_at') {
        delete query.created_from;
        delete query.created_to;
        return;
    }
    if (queryKey === 'end_date') {
        delete query.from_date;
        delete query.to_date;
        return;
    }
    if (queryKey === 'assigned_at') {
        delete query.assigned_from;
        delete query.assigned_to;
        return;
    }
    if (queryKey === 'modified_at') {
        delete query.modified_from;
        delete query.modified_to;
        return;
    }
    if (queryKey === 'office_branch') {
        delete query.lead_branch_source;
        return;
    }
    if (queryKey === 'source') {
        delete query.source_website;
        return;
    }
    if (queryKey === 'budget_from' || queryKey === 'budget_to') {
        delete query.budget_from;
        delete query.budget_to;
    }
};

function setSearchSilently(value) {
    suppressSearchWatcher.value = true
    search.value = value
    queueMicrotask(() => {
        suppressSearchWatcher.value = false
    })
}

const onLeadSearch = (payload) => {
    console.log('🔍 onLeadSearch called with payload:', payload)
    
    if (payload === null || payload?.query === null) {
        activeFilter.value = null
        activeFilters.value = []
        lastQuery.value = null
        setSearchSilently('')
        window.dispatchEvent(new CustomEvent('kanban-lead-live-filter', { detail: { search: '' } }))
        window.dispatchEvent(new CustomEvent('kanban-lead-search-update', { 
            detail: { query: null, activeFilters: [] }
        }))
        return
    }
    
    const query = payload?.query !== undefined ? payload.query : payload
    const pill = payload?.activePill
    
    console.log('Query:', query)
    console.log('Active pill:', pill)
    
    if (pill) {
        activeFilter.value = { id: pill.id, label: pill.label }
    } else if (!activeFilter.value) {
        activeFilter.value = { ...defaultFilter }
    }
    
    lastQuery.value = query && Object.keys(query).length ? { ...query } : null
    let filters = Array.isArray(payload?.activeFilters) ? [...payload.activeFilters] : []
    if (!filters.length && lastQuery.value) {
        filters = buildNavbarFiltersFromQuery(lastQuery.value)
    }
    activeFilters.value = filters

    if (query?.search != null && String(query.search).trim()) {
        setSearchSilently(String(query.search).trim())
    } else {
        setSearchSilently('')
    }
    
    console.log('Active filters:', activeFilters.value)
    console.log('Last query:', lastQuery.value)

    // Instant board filter from modal text fields while the API refreshes.
    window.dispatchEvent(new CustomEvent('kanban-lead-live-filter', {
        detail: {
            search: String(
                query?.search ||
                query?.lead_name ||
                query?.first_name ||
                query?.work_phone ||
                query?.email ||
                ''
            ).trim(),
        },
    }))
    
    window.dispatchEvent(new CustomEvent('kanban-lead-search-update', { 
        detail: { query: lastQuery.value, activeFilters: activeFilters.value }
    }))
    
}

// A filtered link (?filter=…, e.g. a home-dashboard number) was applied by kanban_deal.vue —
// show it as the current search (chips) without dispatching another search.
const onKanbanUrlFilterApplied = (e) => {
    const detail = e?.detail || {}
    const query = detail.query && typeof detail.query === 'object' && Object.keys(detail.query).length
        ? { ...detail.query }
        : null
    activeFilter.value = { ...defaultFilter }
    lastQuery.value = query
    activeFilters.value = Array.isArray(detail.activeFilters) && detail.activeFilters.length
        ? [...detail.activeFilters]
        : buildNavbarFiltersFromQuery(query)
    setSearchSilently('')
}

// قم بتعديل دالة onDealSearch
const onDealSearch = (payload) => {
    console.log('🔍 onDealSearch called with payload:', payload)
    
    if (payload === null || payload?.query === null) {
        activeFilter.value = null
        activeFilters.value = []
        lastQuery.value = null
        
        if (window.__kanbanDealsRef) {
            const dealsComponent = window.__kanbanDealsRef()
            if (dealsComponent && typeof dealsComponent.fetchDeals === 'function') {
                console.log('📞 Calling fetchDeals with null query')
                dealsComponent.fetchDeals(true, null)
            } else {
                console.warn('fetchDeals not found on deals component')
            }
        } else {
            console.warn('window.__kanbanDealsRef is not available')
        }
        
        window.dispatchEvent(new CustomEvent('kanban-deal-search-update', { 
            detail: { query: null, activeFilters: [] }
        }))
        return
    }

    const query = payload?.query !== undefined ? payload.query : payload
    activeFilters.value = Array.isArray(payload?.activeFilters) ? payload.activeFilters : []
    lastQuery.value = query && Object.keys(query).length ? { ...query } : null
    
    console.log('Active filters:', activeFilters.value)
    console.log('Last query:', lastQuery.value)
    
    window.dispatchEvent(new CustomEvent('kanban-deal-search-update', { 
        detail: { query: lastQuery.value, activeFilters: activeFilters.value }
    }))

    if (window.__kanbanDealsRef) {
        const dealsComponent = window.__kanbanDealsRef()
        if (dealsComponent && typeof dealsComponent.fetchDeals === 'function') {
            console.log('📞 Calling fetchDeals with query:', query || null)
            dealsComponent.fetchDeals(true, query || null)
        } else {
            console.warn('fetchDeals not found on deals component')
        }
    } else {
        console.warn('window.__kanbanDealsRef is not available')
    }
}

// تأكد من أن دوال removeFilter و clearSearchFilter تستخدم نفس الطريقة
const removeFilter = (f) => {
    if (!lastQuery.value) return;
    const nextQuery = { ...lastQuery.value };
    dropLinkedQueryKeys(nextQuery, f.queryKey);

    activeFilters.value = activeFilters.value.filter(x => x.id !== f.id);
    lastQuery.value = Object.keys(nextQuery).length ? nextQuery : null;
    if (!Object.keys(nextQuery).length) {
          activeFilter.value = null;
            activeFilters.value = [];
            lastQuery.value = null;
            if (searchDebounceTimer.value) {
                clearTimeout(searchDebounceTimer.value);
                searchDebounceTimer.value = null;
            }
            suppressSearchWatcher.value = true;
            search.value = '';
            nextTick(() => {
                suppressSearchWatcher.value = false;
            });
    }

    const payload = { query: lastQuery.value, activeFilters: activeFilters.value };
    if (activeKanbanTab.value === 'deals') {
        window.dispatchEvent(new CustomEvent('kanban-deal-search', { detail: payload }));
    } else {
        window.dispatchEvent(new CustomEvent('kanban-lead-search', { detail: payload }));
    }
};

/**
 * Super admin + user #30 (User::canUseDuplicateFilters), lead boards only (the API ignores
 * has_duplicate for anyone else).
 * State lives in lastQuery.has_duplicate; the button itself is the indicator (no search chip).
 */
const showDuplicatesToggle = computed(() =>
    (isSuperAdmin.value || Number(user.value?.id) === 30) && canUseLeadSearchModal.value && activeKanbanTab.value !== 'deals'
);
const duplicatesOnly = computed(() => !!lastQuery.value?.has_duplicate);
// Same toggle for the "Blacklisted" label (has_blacklist, super admin only on the API too).
const blacklistOnly = computed(() => !!lastQuery.value?.has_blacklist);

const toggleDuplicatesOnly = () => toggleQueryFlag('has_duplicate', 'duplicatesOnly');
const toggleBlacklistOnly = () => toggleQueryFlag('has_blacklist', 'blacklistOnly');
// "Broker" toggle (broker_only): super admin only, on the API too.
const showBrokerToggle = computed(() => isSuperAdmin.value && showDuplicatesToggle.value);
const brokerOnly = computed(() => !!lastQuery.value?.broker_only);
const toggleBrokerOnly = () => toggleQueryFlag('broker_only', 'brokerOnly');

/** Board FLAGS chips (leads.vue) ask the navbar to flip a flag; the query lives here. */
function onLeadFlagToggle(event) {
    if (!showDuplicatesToggle.value) return;
    const flag = event?.detail?.flag;
    if (flag === 'has_duplicate') toggleDuplicatesOnly();
    else if (flag === 'has_blacklist') toggleBlacklistOnly();
    else if (flag === 'broker_only' && showBrokerToggle.value) toggleBrokerOnly();
}

const toggleQueryFlag = (key, liveKey) => {
    const nextQuery = lastQuery.value ? { ...lastQuery.value } : {};
    const turningOn = !nextQuery[key];

    if (turningOn) {
        nextQuery[key] = '1';
    } else {
        delete nextQuery[key];
    }

    lastQuery.value = Object.keys(nextQuery).length ? nextQuery : null;
    if (!lastQuery.value) {
        activeFilter.value = null;
        activeFilters.value = [];
    } else if (!activeFilter.value) {
        activeFilter.value = { ...defaultFilter };
    }

    // Instant: filter loaded cards (duplicate_no / has_service_duplicate) while the board API catches up.
    window.dispatchEvent(new CustomEvent('kanban-lead-live-filter', {
        detail: {
            search: String(search.value || '').trim(),
            [liveKey]: turningOn,
        },
    }));
    if (!turningOn) {
        isSearchLoading.value = false;
        window.dispatchEvent(new CustomEvent('kanban-lead-search-loading', { detail: { loading: false } }));
    }

    window.dispatchEvent(new CustomEvent('kanban-lead-search', {
        detail: { query: lastQuery.value, activeFilters: activeFilters.value },
    }));
};

const clearMoreFilters = () => {
    const list = activeFilters.value || [];
    if (list.length <= 2) return;
    const keep = list.slice(0, 2);
    const remove = list.slice(2);
    const nextQuery = lastQuery.value ? { ...lastQuery.value } : {};

    remove.forEach(f => {
        dropLinkedQueryKeys(nextQuery, f.queryKey);
    });

    activeFilters.value = keep;
    lastQuery.value = Object.keys(nextQuery).length ? nextQuery : null;
    if (!Object.keys(nextQuery).length) {
        activeFilter.value = null;
        activeFilters.value = [];
        lastQuery.value = null;
        if (searchDebounceTimer.value) {
            clearTimeout(searchDebounceTimer.value);
            searchDebounceTimer.value = null;
        }
        suppressSearchWatcher.value = true;
        search.value = '';
        nextTick(() => {
            suppressSearchWatcher.value = false;
        });
    }
    
    const payload = { query: lastQuery.value, activeFilters: activeFilters.value };
    if (activeKanbanTab.value === 'deals') {
        window.dispatchEvent(new CustomEvent('kanban-deal-search', { detail: payload }));
    } else {
        window.dispatchEvent(new CustomEvent('kanban-lead-search', { detail: payload }));
    }
};

const clearSearchFilter = () => {
    activeFilter.value = null;
    activeFilters.value = [];
    lastQuery.value = null;
    lastLeadSearchFingerprint = '';
    // Prevent watch(search) from firing a second clear/refetch after this explicit dispatch.
    if (searchDebounceTimer.value) {
        clearTimeout(searchDebounceTimer.value);
        searchDebounceTimer.value = null;
    }
    suppressSearchWatcher.value = true;
    search.value = '';
    showSearchModal.value = false;
    isSearchLoading.value = false;
    nextTick(() => {
        suppressSearchWatcher.value = false;
    });

    // Instant: drop live text filter; board restores from pre-search snapshot in leads.vue.
    window.dispatchEvent(new CustomEvent('kanban-lead-live-filter', { detail: { search: '' } }));
    window.dispatchEvent(new CustomEvent('kanban-lead-search-loading', { detail: { loading: false } }));
    
    if (activeKanbanTab.value === 'deals') {
        window.dispatchEvent(new CustomEvent('kanban-deal-search', { detail: null }));
    } else {
        window.dispatchEvent(new CustomEvent('kanban-lead-search', { detail: null }));
    }
};

function updateSearchDropdownPosition() {
    const anchor = searchDropdownAnchorRef.value;
    if (!anchor || typeof anchor.getBoundingClientRect !== 'function') return;
    const rect = anchor.getBoundingClientRect();
    if (!rect.width && !rect.height) return;
    searchDropdownStyle.value = {
        position: 'fixed',
        top: `${Math.round(rect.bottom + 8)}px`,
        right: `${Math.round(Math.max(12, window.innerWidth - rect.right))}px`,
        left: 'auto',
        width: 'min(1140px, calc(100vw - 24px))',
        maxWidth: 'calc(100vw - 24px)',
        zIndex: 15000,
    };
}

function onSearchDropdownReposition() {
    if (showSearchModal.value) {
        updateSearchDropdownPosition();
    }
}

// Prevent the same click that opens the popup from immediately closing it.
let ignoreSearchOutsideClick = false;
let ignoreSearchOutsideClickTimer = null;
const searchModalMounted = ref(false);
let modalOpenObserver = null;
let modalOpenFrame = 0;
let shellPopupIdle = 0;
let shellPopupUsesIdle = false;
let shellPopupsCancelled = false;
let shellPopupGeneration = 0;
let shellPopupsStarted = false;
// True while any *other* app modal (Create Lead/Deal, Add Stage, Settings, ...) is
// showing — disables the nav search input outright so it can't silently steal
// focus/keystrokes meant for that modal's own fields.
const isAnyModalOpen = ref(false);
// Matches both real Bootstrap modals (.modal.show) and this app's many custom,
// Teleported overlay modals that don't use BModal at all — e.g. the deals/leads
// StageChangeReasonModal.vue (.stage-reason-modal-overlay / .stage-change-modal-overlay),
// Deals.vue's stage editor (.stage-modal-overlay), owner/document preview overlays
// (*-modal-overlay), etc. Without the second half, typing into any of those
// custom-overlay modals wasn't recognized as "a modal is open" at all, so the nav
// search input stayed enabled and could still steal the keystrokes.
//
// A handful of these overlay divs don't happen to have "modal" in their class name
// (CompleteStageFieldsModal.vue's `.complete-fields-overlay`, DateTimePicker.vue's
// `.date-time-picker-overlay`, leads.vue's bulk pickers `.lead-bulk-overlay`,
// DealFilterFieldSettingsModal.vue's `.deal-field-settings-overlay`) — those are
// listed explicitly rather than matched by a bare `[class*="overlay"]`, since that
// would also match small decorative overlays that aren't modals at all (e.g.
// PropertyDetails' `.image-overlay` badge on a gallery image), permanently
// disabling the nav search on any page that happens to render one of those.
const ANY_MODAL_OPEN_SELECTOR =
  '.modal.show, [class*="modal-overlay"], .complete-fields-overlay, .date-time-picker-overlay, .lead-bulk-overlay, .deal-field-settings-overlay';

function armIgnoreOutsideClick(ms = 150) {
    ignoreSearchOutsideClick = true;
    if (ignoreSearchOutsideClickTimer) clearTimeout(ignoreSearchOutsideClickTimer);
    ignoreSearchOutsideClickTimer = setTimeout(() => {
        ignoreSearchOutsideClick = false;
        ignoreSearchOutsideClickTimer = null;
    }, ms);
}

function isInsideSearchUi(target) {
    if (!target || typeof target.closest !== 'function') return false;

    // Main search popup + date/budget overlays (budget-dropdown is Teleported
    // to <body> from inside LeadSearchModal/DealSearchModal, so it lives
    // outside both `anchor` and `panel` below and must be matched by class).
    if (target.closest(
        '.lead-search-dropdown-outer, .lead-search-dropdown-panel, .lead-search-date-backdrop, .lr-date-modal, .budget-dropdown, .lead-search-phone__menu'
    )) {
        return true;
    }

    // Any other modal (Bootstrap-based Create Lead/Deal/Settings, or one of the app's
    // custom Teleported overlay modals like StageChangeReasonModal.vue) that is
    // currently open owns this click, even if it lands on a v-select/popper element
    // that would otherwise match the generic checks below — those selectors aren't
    // unique to the search popup's own fields, and without this guard the popup stayed
    // open (and kept floating above the other modal, stealing its keystrokes) whenever
    // the user picked a field inside that modal.
    if (target.closest(ANY_MODAL_OPEN_SELECTOR) && document.querySelector(ANY_MODAL_OPEN_SELECTOR)) {
        return false;
    }

    // vue-select menus are appended to <body>, so they live outside the popup DOM.
    if (target.closest(
        '.vs__dropdown-menu, .vs__dropdown-option, .v-select, .vs--open, [data-popper-placement]'
    )) {
        return true;
    }

    if (target.closest('.search-wrapper, .search-filter-btn, .search-icon-btn, .search-clear-btn, .search-input-container')) {
        return true;
    }

    const anchor = searchDropdownAnchorRef.value;
    const panel = searchDropdownPanelRef.value;
    if (anchor?.contains?.(target)) return true;
    if (panel?.contains?.(target)) return true;
    return false;
}

function closeSearchModal() {
    showSearchModal.value = false;
    searchInputFocused.value = false;
}

const openSearchModal = (event) => {
    event?.preventDefault?.();
    event?.stopPropagation?.();

    if (!canUseLeadSearchModal.value) {
        searchInputFocused.value = true;
        nextTick(() => {
            const searchInput = searchDropdownAnchorRef.value?.querySelector?.('.search-input');
            if (searchInput) searchInput.focus();
        });
        return;
    }

    armIgnoreOutsideClick(150);
    updateSearchDropdownPosition();
    searchModalMounted.value = true;
    showSearchModal.value = true;
    searchInputFocused.value = true;
    nextTick(() => updateSearchDropdownPosition());
};

const onKanbanOpenSearchEvent = () => {
    openSearchModal();
};

function onSearchModalModelUpdate(val) {
    if (!val) {
        closeSearchModal();
        return;
    }
    showSearchModal.value = true;
}

function onKanbanLeadSearchLoading(e) {
    isSearchLoading.value = !!e?.detail?.loading;
}

let searchBlurTimeout = null;
function onSearchFocus() {
    if (searchBlurTimeout) {
        clearTimeout(searchBlurTimeout);
        searchBlurTimeout = null;
    }
    searchInputFocused.value = true;
    if (!canUseLeadSearchModal.value) return;
    openSearchModal();
}

function onSearchBlur() {
    // Do NOT close the advanced popup on input blur.
    // Selecting vue-select options (append-to-body) blurs the navbar input and
    // would incorrectly close the whole popup. Outside-click handles closing.
    searchBlurTimeout = setTimeout(() => {
        searchInputFocused.value = false;
        searchBlurTimeout = null;
    }, 180);
}

function onDocumentPointerDown(e) {
    if (!showSearchModal.value) return;
    if (ignoreSearchOutsideClick) return;
    if (isInsideSearchUi(e.target)) return;
    closeSearchModal();
}

function onDocumentClick(e) {
    if (!showSearchModal.value) return;
    if (ignoreSearchOutsideClick) return;
    if (isInsideSearchUi(e.target)) return;
    closeSearchModal();
}

watch(showSearchModal, (open) => {
    if (open) {
        searchModalMounted.value = true;
        nextTick(updateSearchDropdownPosition);
    }
});
// BIG Profile Details panel (slide-in from right)
const isProfilePanelOpen = ref(false);
const showThemeModal = ref(false);
const mobileAvatarFailed = ref(false);
const profilePanel = ref(null);

function openThemeModal() {
  showThemeModal.value = true;
}

const notificationBell = ref(null);
const profileDropdown = ref(null);

function openProfilePanel() {
  if (notificationBell.value && notificationBell.value.showDropdown) {
    notificationBell.value.closeNotifications();
  }
  if (isProfilePanelOpen.value) {
    closeProfilePanel();
    return;
  }
  isProfilePanelOpen.value = true;
}

const myQrCardOpen = ref(false);
const { qrCardEnabled } = useQrCardStatus();
function openMyQrCard() {
  closeProfilePanel();
  myQrCardOpen.value = true;
}

function closeProfilePanel() {
  isProfilePanelOpen.value = false;
}

function handleNotificationToggle() {
  if (isProfilePanelOpen.value) {
    closeProfilePanel();
  }
}

const lastActiveText = computed(() => {
  const raw = user.value?.last_login_at || user.value?.last_active;
  if (!raw) return '—';
  const d = new Date(raw);
  const now = new Date();
  const diffMs = now - d;
  const diffMins = Math.floor(diffMs / 60000);
  if (diffMins < 1) return 'Just now';
  if (diffMins < 60) return `${diffMins} min ago`;
  const diffHours = Math.floor(diffMins / 60);
  if (diffHours < 24) return `${diffHours}h ago`;
  const diffDays = Math.floor(diffHours / 24);
  return `${diffDays}d ago`;
});

const memberSinceFormatted = computed(() => {
  const raw = user.value?.created_at || user.value?.member_since || user.value?.created_at;
  if (!raw) return '—';
  const d = new Date(raw);
  if (isNaN(d.getTime())) return raw;
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  const h = String(d.getHours()).padStart(2, '0');
  const min = String(d.getMinutes()).padStart(2, '0');
  return `${y}-${m}-${day} ${h}:${min}`;
});

const firstName = computed(() => {
  const u = user.value;
  if (!u?.name) return '—';
  const parts = (u.name || '').trim().split(/\s+/);
  return parts[0] || '—';
});
const lastName = computed(() => {
  const u = user.value;
  if (!u?.name) return '—';
  const parts = (u.name || '').trim().split(/\s+/);
  return parts.length > 1 ? parts.slice(1).join(' ') : '—';
});
const notificationLanguage = computed(() => {
  const u = user.value;
  return u?.notification_language || u?.locale || 'English';
});
// UserResource exposes a few branch-like fields depending on how the user is set up
// (CRM hierarchy office vs. HR employee profile's company branch) — fall back through
// whichever is populated rather than assuming one is always present.
const userBranchName = computed(() => {
  const u = user.value;
  return u?.office_name || u?.admin_parent_name || u?.branch || '—';
});

// Personal Info edit mode (First Name, Last Name, Email, Phone)
const isPersonalInfoEditing = ref(false);
const personalInfoEdit = ref({
  first_name: '',
  last_name: '',
  email: '',
  phone: '',
});

function startPersonalInfoEdit() {
  const u = user.value;
  const parts = (u?.name || '').trim().split(/\s+/);
  personalInfoEdit.value = {
    first_name: parts[0] || '',
    last_name: parts.length > 1 ? parts.slice(1).join(' ') : '',
    email: u?.email || '',
    phone: u?.phone || '',
  };
  isPersonalInfoEditing.value = true;
}

function cancelPersonalInfoEdit() {
  isPersonalInfoEditing.value = false;
}

async function savePersonalInfoEdit() {
  const u = user.value;
  if (!u || !u.id) {
    Swal.fire({
      icon: 'error',
      title: 'Error',
      text: 'User data not found',
      confirmButtonColor: '#3085d6'
    });
    return;
  }

  try {
    // Get form values
    const first = (personalInfoEdit.value.first_name || '').trim();
    const last = (personalInfoEdit.value.last_name || '').trim();
    const email = (personalInfoEdit.value.email || '').trim();
    const phone = (personalInfoEdit.value.phone || '').trim();

    // Basic validation
    if (!first || !email) {
      Swal.fire({
        icon: 'error',
        title: 'Validation Error',
        text: 'Please fill in all required fields (First Name and Email)',
        confirmButtonColor: '#3085d6'
      });
      return;
    }

    // Email domain validation - must match the active company domain
    const emailPattern = /^[a-zA-Z0-9._%+-]+@[^\s@]+$/;
    if (!emailPattern.test(email) || !String(email).toLowerCase().endsWith(brandEmailSuffix())) {
      Swal.fire({
        icon: 'error',
        title: 'Invalid Email',
        text: `Email must be from ${brandEmailSuffix()} domain`,
        confirmButtonColor: '#3085d6'
      });
      return;
    }

    // Create FormData
    const formData = new FormData();
    const fullName = [first, last].filter(Boolean).join(' ');
    
    formData.append('name', fullName);
    formData.append('email', email);
    if (phone) {
      formData.append('phone', phone);
    }
    formData.append('_method', 'PUT'); // For Laravel/PHP backend

    const token = localStorage.getItem('token');
    if (!token) {
      Swal.fire({
        icon: 'error',
        title: 'Authentication Error',
        text: 'Authentication token not found',
        confirmButtonColor: '#3085d6'
      });
      return;
    }

    const url = `${getApiBaseUrl()}/users/${u.id}`;
    
    const response = await fetch(url, {
      method: 'POST',
      headers: {
        'Authorization': `Bearer ${token}`,
        'Accept': 'application/json'
      },
      body: formData
    });

    if (response.ok) {
      const result = await response.json();
      const updatedUser = result.data || result.user || result;
      
      // Update local user data
      user.value = {
        ...u,
        name: fullName,
        email: email,
        phone: phone,
        ...updatedUser
      };
      
      // Persist to localStorage
      try {
        localStorage.setItem('user', JSON.stringify(user.value));
      } catch (e) {
        console.warn('Could not persist user to localStorage', e);
      }
      
      Swal.fire({
        icon: 'success',
        title: 'Success',
        text: 'Profile information updated successfully!',
        confirmButtonColor: '#3085d6',
        timer: 2000,
        showConfirmButton: true
      });
      
      isPersonalInfoEditing.value = false;
    } else {
      const errorText = await response.text();
      let errorData;
      try {
        errorData = JSON.parse(errorText);
      } catch (e) {
        errorData = { message: errorText };
      }

      if (errorData.errors) {
        const errorMessages = Object.values(errorData.errors).flat().join(', ');
        Swal.fire({
          icon: 'error',
          title: 'Validation Error',
          text: errorMessages,
          confirmButtonColor: '#3085d6'
        });
      } else {
        throw new Error(errorData.message || `Failed to update profile: ${response.status}`);
      }
    }

  } catch (error) {
    console.error("Error saving user profile:", error);
    Swal.fire({
      icon: 'error',
      title: 'Error',
      text: `Failed to update profile: ${error.message}`,
      confirmButtonColor: '#3085d6'
    });
  }
}

function teamMemberDisplayName(member) {
  if (member.first_name != null || member.last_name != null) {
    return [member.first_name, member.last_name].filter(Boolean).join(' ').trim() || member.name || '—';
  }
  return member.name || '—';
}

const avatarInput = ref(null);

function onAvatarChange(event) {
  const file = event.target?.files?.[0];
  if (!file || !file.type.startsWith('image/')) return;
  const reader = new FileReader();
  reader.onload = () => {
    const u = user.value;
    if (!u) return;
    user.value = { ...u, avatar: reader.result };
    try {
      localStorage.setItem('user', JSON.stringify(user.value));
    } catch (e) {
      console.warn('Could not persist user to localStorage', e);
    }
  };
  reader.readAsDataURL(file);
  event.target.value = '';
}

// Fetched from API: current user profile + team members (who is under this user by role)
const profileLoading = ref(false);
const fetchedTeamMembers = ref([]);
const teamMembersTotal = ref(0);
const teamPage = ref(1);
const teamLoadingMore = ref(false);

function mapTeamMembers(list) {
  return (list || []).map((m) => ({
    id: m.id,
    name: m.name,
    first_name: m.first_name,
    last_name: m.last_name,
    email: m.email,
    phone: m.phone,
    avatar: m.avatar,
    role_name: m.role_name,
    role: m.role_name,
    status: m.status,
    online: m.status === 'active',
    created_at: m.created_at,
  }));
}

async function fetchProfileAndTeam() {
  const currentUser = user.value;
  if (!currentUser?.id) return;
  profileLoading.value = true;
  fetchedTeamMembers.value = [];
  teamMembersTotal.value = 0;
  teamPage.value = 1;
  try {
    const [profileRes, teamRes] = await Promise.all([
      api.get(`/users/${currentUser.id}`),
      api.get(`/users/${currentUser.id}/team-members/recursive`, { params: { page: 1, per_page: teamPageSize } }).catch(() => ({ data: { data: [] } })),
    ]);
    if (profileRes.data?.data) {
      const apiUser = profileRes.data.data;
      user.value = { ...currentUser, ...apiUser, name: apiUser.name ?? currentUser.name, email: apiUser.email ?? currentUser.email, phone: apiUser.phone ?? currentUser.phone, role_name: apiUser.role_name ?? currentUser.role_name, status: apiUser.status ?? currentUser.status, created_at: apiUser.created_at ?? currentUser.created_at, avatar: apiUser.avatar ?? currentUser.avatar };
    }
    const list = teamRes.data?.data;
    if (Array.isArray(list)) {
      fetchedTeamMembers.value = mapTeamMembers(list);
      teamMembersTotal.value = teamRes.data?.meta?.total ?? list.length;
    }
  } catch (e) {
    console.warn('Profile/team fetch failed:', e);
  } finally {
    profileLoading.value = false;
  }
}

const teamMembersList = computed(() => {
  if (fetchedTeamMembers.value.length > 0) return fetchedTeamMembers.value;
  const list = user.value?.team_members || [];
  if (Array.isArray(list) && list.length) return list;
  return [];
});




const isShowOnlyListing = computed(() => {
  if (!user.value) return false;
  
  const isAdminUser = user.value.roles?.includes('only show listings');
  
  return isAdminUser;
});
const teamPageSize = 6;

const visibleTeamMembers = computed(() => teamMembersList.value);

const hasMoreTeamMembers = computed(() => teamMembersList.value.length < teamMembersTotal.value);

async function loadMoreTeamMembers() {
  const currentUser = user.value;
  if (!currentUser?.id || teamLoadingMore.value || !hasMoreTeamMembers.value) return;
  teamLoadingMore.value = true;
  try {
    const nextPage = teamPage.value + 1;
    const res = await api.get(`/users/${currentUser.id}/team-members/recursive`, { params: { page: nextPage, per_page: teamPageSize } });
    const list = res.data?.data;
    if (Array.isArray(list) && list.length) {
      fetchedTeamMembers.value = [...fetchedTeamMembers.value, ...mapTeamMembers(list)];
      teamPage.value = nextPage;
      teamMembersTotal.value = res.data?.meta?.total ?? teamMembersTotal.value;
    }
  } catch (e) {
    console.warn('Load more team members failed:', e);
  } finally {
    teamLoadingMore.value = false;
  }
}

// إعداد listener للنقر خارج dropdowns
function setupClickOutsideListener() {
  document.addEventListener('click', handleClickOutside);
}

function handleClickOutside(event) {
  // Notification dropdown: handled inside NotificationBell (Teleport + refs); avoid broken notificationDropdown ref here.

  if (isProfilePanelOpen.value && profilePanel.value && !profilePanel.value.contains(event.target) && profileDropdown.value && !profileDropdown.value.contains(event.target)) {
    closeProfilePanel();
  }
}

watch(isProfilePanelOpen, (open) => {
  if (open && user.value?.id) {
    fetchProfileAndTeam();
  }
});

watch(
  () => route.path,
  (path) => {
    if (isCrmRoute(path) || resolveCrmSection(path)) {
      restoreCrmSectionFromStorage()
    }
  },
)

// Due, unread announcements shown one at a time. Shared shell poll (90s, pauses
// when the tab is hidden) so one that becomes due while logged in still pops up.
const pendingAnnouncementPopups = ref([]);
const activeAnnouncementPopup = ref(null);
const closingAnnouncementPopup = ref(false);
let unsubscribeAnnouncementPoll = null;

function onUnreadAnnouncements(items) {
  try {
    const incoming = Array.isArray(items) ? items : [];
    const knownIds = new Set(pendingAnnouncementPopups.value.map((a) => a.id));
    if (activeAnnouncementPopup.value) knownIds.add(activeAnnouncementPopup.value.id);

    for (const item of incoming) {
      if (!knownIds.has(item.id)) {
        pendingAnnouncementPopups.value.push(item);
        knownIds.add(item.id);
      }
    }

    if (!activeAnnouncementPopup.value) {
      showNextAnnouncementPopup();
    }
  } catch (error) {
    console.warn('Unable to load announcement popups', error);
  }
}

function showNextAnnouncementPopup() {
  activeAnnouncementPopup.value = pendingAnnouncementPopups.value.shift() || null;
}

async function closeAnnouncementPopup() {
  const item = activeAnnouncementPopup.value;
  if (!item || closingAnnouncementPopup.value) return;
  closingAnnouncementPopup.value = true;
  try {
    await getAnnouncement(item.id);
  } catch (error) {
    console.warn('Failed to mark announcement as read', error);
  } finally {
    closingAnnouncementPopup.value = false;
    showNextAnnouncementPopup();
  }
}

// Birthday self-celebration popup: shown once per unread `birthday_self`
// database notification, polled the same way as announcement popups so it
// still appears if the birthday notification lands while already logged in.
// Dismissed ids are also remembered in sessionStorage so a slow/failed
// mark-as-read call (or another poll tick firing before it lands) can never
// bring the same popup back a second time in this browser tab.
const activeBirthdayPopup = ref(null);
const closingBirthdayPopup = ref(false);
let unsubscribeBirthdayPoll = null;
const BIRTHDAY_SELF_NOTIFICATION_TYPE = 'App\\Notifications\\BirthdaySelfNotification';
const BIRTHDAY_POPUP_SEEN_KEY = 'birthday_popup_seen_ids';

function getSeenBirthdayPopupIds() {
  try {
    return new Set(JSON.parse(sessionStorage.getItem(BIRTHDAY_POPUP_SEEN_KEY) || '[]'));
  } catch (error) {
    return new Set();
  }
}

function markBirthdayPopupSeen(id) {
  try {
    const seen = getSeenBirthdayPopupIds();
    seen.add(id);
    sessionStorage.setItem(BIRTHDAY_POPUP_SEEN_KEY, JSON.stringify([...seen]));
  } catch (error) {
    // sessionStorage unavailable (e.g. private mode) — server-side read_at still guards it.
  }
}

function birthdayPopupDayKey() {
  const d = new Date();
  const day = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  let userId = 'me';
  try {
    userId = JSON.parse(localStorage.getItem('user') || '{}')?.id || 'me';
  } catch {
    userId = 'me';
  }
  return `birthday_popup_dismissed:${userId}:${day}`;
}

function birthdayPopupDismissedToday() {
  try {
    return localStorage.getItem(birthdayPopupDayKey()) === '1';
  } catch {
    return false;
  }
}

function dismissBirthdayPopupForToday() {
  try {
    localStorage.setItem(birthdayPopupDayKey(), '1');
  } catch {
    /* private mode */
  }
}

async function loadBirthdayPopup(birthdayPayload = null) {
  if (activeBirthdayPopup.value || birthdayPopupDismissedToday()) return;
  try {
    // Reuse shared /auth/birthdays/today from useShellPolling (not a second poller).
    const notesRes = await api.get('/auth/notifications', {
      params: { type: BIRTHDAY_SELF_NOTIFICATION_TYPE },
    });
    const items = Array.isArray(notesRes?.data?.data) ? notesRes.data.data : [];
    const seen = getSeenBirthdayPopupIds();
    const unread = items.find(
      (n) => n.type === BIRTHDAY_SELF_NOTIFICATION_TYPE && !n.read_at && !seen.has(n.id),
    );
    const birthday = birthdayPayload || getCachedTodaysBirthdays() || {};
    setBirthdayBackgroundActive(!!birthday.has_birthday);
    if (!birthday.has_birthday && !unread) return;
    const firstName = typeof birthday.first_name === 'string' ? birthday.first_name.trim() : '';
    activeBirthdayPopup.value = unread || {
      id: null,
      data: {
        message: firstName
          ? `🎉 Happy Birthday, ${firstName}! Wishing you a fantastic day.`
          : '🎉 Happy Birthday! Wishing you a fantastic day.',
      },
    };
  } catch (error) {
    console.warn('Unable to load birthday popup', error);
  }
}

async function closeBirthdayPopup() {
  const item = activeBirthdayPopup.value;
  if (!item || closingBirthdayPopup.value) return;
  closingBirthdayPopup.value = true;
  dismissBirthdayPopupForToday();
  if (item.id) markBirthdayPopupSeen(item.id);
  try {
    if (item.id) await api.post(`/auth/notifications/${item.id}/read`);
  } catch (error) {
    console.warn('Failed to mark birthday notification as read', error);
  } finally {
    closingBirthdayPopup.value = false;
    activeBirthdayPopup.value = null;
  }
}

// تحميل بيانات المستخدم والإعدادات
onMounted(() => {
  loadUserData();
  loadNotificationSettings();
  setupClickOutsideListener();
  fetchListingTabCounts();
  // A new navbar instance must be allowed to poll. Unmount sets the cancel
  // flag and bumps the generation so a stale idle callback cannot start a
  // second loop after this instance is gone.
  shellPopupsCancelled = false;
  const popupGeneration = ++shellPopupGeneration;
  // Badge counts paint the sidebar. Announcement and birthday calls wait until
  // the browser is idle so they do not compete with that first request.
  const startShellPopups = () => {
    shellPopupIdle = 0;
    if (shellPopupsCancelled || popupGeneration !== shellPopupGeneration || shellPopupsStarted) {
      return;
    }
    shellPopupsStarted = true;
    unsubscribeAnnouncementPoll = subscribeUnreadAnnouncements(onUnreadAnnouncements);
    unsubscribeBirthdayPoll = subscribeTodaysBirthdays((payload) => {
      loadBirthdayPopup(payload);
    });
  };
  if (typeof window.requestIdleCallback === 'function') {
    shellPopupUsesIdle = true;
    shellPopupIdle = window.requestIdleCallback(startShellPopups, { timeout: 2000 });
  } else {
    shellPopupIdle = window.setTimeout(startShellPopups, 300);
  }
   if (isCrmRoute(route.path)) {
     restoreCrmSectionFromStorage();
   }
     document.removeEventListener('mousedown', onDocumentPointerDown, true);
     document.addEventListener('mousedown', onDocumentPointerDown, true);
     document.removeEventListener('click', onDocumentClick);
     document.addEventListener('click', onDocumentClick);
     window.removeEventListener('resize', onSearchDropdownReposition);
     window.addEventListener('resize', onSearchDropdownReposition);
     window.removeEventListener('scroll', onSearchDropdownReposition, true);
     window.addEventListener('scroll', onSearchDropdownReposition, true);
     window.removeEventListener('kanban-lead-search-loading', onKanbanLeadSearchLoading);
     window.addEventListener('kanban-lead-search-loading', onKanbanLeadSearchLoading);
  window.removeEventListener('kanban-lead-search-update', onKanbanSearchUpdate);
  window.removeEventListener('kanban-deal-search-update', onKanbanSearchUpdate);
  window.addEventListener('kanban-lead-search-update', onKanbanSearchUpdate);
  window.addEventListener('kanban-deal-search-update', onKanbanSearchUpdate);

  window.removeEventListener('kanban-tab-change', onKanbanTabChangeFromPage)
  window.removeEventListener('kanban-deal-type-change', onDealTypeChangeFromPage)
  window.removeEventListener('kanban-deals-board-view', onDealsBoardViewFromPage)
  window.removeEventListener('marketing-tab-change', onMarketingTabChangeFromPage)
  window.removeEventListener('kanban-url-filter-applied', onKanbanUrlFilterApplied)
  window.removeEventListener('kanban-open-search', onKanbanOpenSearchEvent)
  window.addEventListener('kanban-tab-change', onKanbanTabChangeFromPage)
  window.addEventListener('lead-pool-access-changed', onLeadPoolAccessChanged)
  window.addEventListener('kanban-deal-type-change', onDealTypeChangeFromPage)
  window.addEventListener('kanban-deals-board-view', onDealsBoardViewFromPage)
  window.addEventListener('marketing-tab-change', onMarketingTabChangeFromPage)
  window.addEventListener('kanban-url-filter-applied', onKanbanUrlFilterApplied)
  window.addEventListener('kanban-open-search', onKanbanOpenSearchEvent)
  window.removeEventListener('kanban-lead-flag-toggle', onLeadFlagToggle)
  window.addEventListener('kanban-lead-flag-toggle', onLeadFlagToggle)
  loadStoredDealType()

  // Disable the nav search input the instant another modal (Create Lead/Deal, Add
  // Stage, Settings, ...) opens, so it can't silently steal focus/keystrokes meant
  // for that modal's own fields. Also blurs it if it already had focus right as the
  // modal appeared (a click-based guard can't catch that — no new click happens).
  const syncModalOpenState = () => {
    modalOpenFrame = 0
    const open = !!document.querySelector(ANY_MODAL_OPEN_SELECTOR)
    isAnyModalOpen.value = open
    if (!open) return
    const active = document.activeElement
    if (active && active.classList?.contains('search-input')) {
      active.blur()
    }
    closeSearchModal()
  }
  // Kanban and listing grids toggle classes constantly. One frame is enough
  // to notice a modal; checking on every class change stalls the page.
  if (modalOpenObserver) {
    modalOpenObserver.disconnect();
    modalOpenObserver = null;
  }
  if (modalOpenFrame) {
    window.cancelAnimationFrame(modalOpenFrame);
    modalOpenFrame = 0;
  }
  modalOpenObserver = new MutationObserver(() => {
    if (modalOpenFrame) return
    modalOpenFrame = window.requestAnimationFrame(syncModalOpenState)
  })
  modalOpenObserver.observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'] })
});

function onKanbanSearchUpdate(event) {
  if (!event?.detail) return
  activeFilters.value = event.detail.activeFilters || []
  lastQuery.value = event.detail.query
  if (!event.detail.query?.search) {
    search.value = ''
  }
}

onUnmounted(() => {
  shellPopupsCancelled = true
  shellPopupGeneration += 1
  shellPopupsStarted = false
  if (shellPopupIdle) {
    if (shellPopupUsesIdle && typeof window.cancelIdleCallback === 'function') {
      window.cancelIdleCallback(shellPopupIdle)
    } else {
      window.clearTimeout(shellPopupIdle)
    }
    shellPopupIdle = 0
  }
  if (typeof unsubscribeAnnouncementPoll === 'function') {
    unsubscribeAnnouncementPoll();
    unsubscribeAnnouncementPoll = null;
  }
  if (typeof unsubscribeBirthdayPoll === 'function') {
    unsubscribeBirthdayPoll();
    unsubscribeBirthdayPoll = null;
  }
  if (modalOpenFrame) {
    window.cancelAnimationFrame(modalOpenFrame)
    modalOpenFrame = 0
  }
  if (modalOpenObserver) {
    modalOpenObserver.disconnect();
    modalOpenObserver = null;
  }
  document.removeEventListener('click', handleClickOutside);
  document.removeEventListener('mousedown', onDocumentPointerDown, true);
  document.removeEventListener('click', onDocumentClick);
  window.removeEventListener('resize', onSearchDropdownReposition);
  window.removeEventListener('scroll', onSearchDropdownReposition, true);
  window.removeEventListener('kanban-lead-search-loading', onKanbanLeadSearchLoading);
  window.removeEventListener('kanban-lead-search-update', onKanbanSearchUpdate)
  window.removeEventListener('kanban-deal-search-update', onKanbanSearchUpdate)
  window.removeEventListener('kanban-tab-change', onKanbanTabChangeFromPage)
  window.removeEventListener('lead-pool-access-changed', onLeadPoolAccessChanged)
  window.removeEventListener('kanban-deal-type-change', onDealTypeChangeFromPage)
  window.removeEventListener('kanban-deals-board-view', onDealsBoardViewFromPage)
  window.removeEventListener('marketing-tab-change', onMarketingTabChangeFromPage)
  window.removeEventListener('kanban-url-filter-applied', onKanbanUrlFilterApplied)
  window.removeEventListener('kanban-open-search', onKanbanOpenSearchEvent)
  window.removeEventListener('kanban-lead-flag-toggle', onLeadFlagToggle)
  if (searchDebounceTimer.value) {
    clearTimeout(searchDebounceTimer.value);
    searchDebounceTimer.value = null;
  }
  if (ignoreSearchOutsideClickTimer) {
    clearTimeout(ignoreSearchOutsideClickTimer);
    ignoreSearchOutsideClickTimer = null;
  }
  if (searchBlurTimeout) {
    clearTimeout(searchBlurTimeout);
    searchBlurTimeout = null;
  }
});

function loadUserData() {
  const userData = localStorage.getItem('user');
  if (userData) {
    user.value = JSON.parse(userData);
  }
  mobileAvatarFailed.value = false;
}

function loadNotificationSettings() {
  const soundSetting = localStorage.getItem('notification_sound');
  const browserSetting = localStorage.getItem('browser_notifications');
  
  if (soundSetting !== null) {
    soundEnabled.value = JSON.parse(soundSetting);
  }
  
  if (browserSetting !== null) {
    browserNotificationsEnabled.value = JSON.parse(browserSetting);
  }
}

function toggleSound() {
  localStorage.setItem('notification_sound', soundEnabled.value);
  console.log('🔊 Sound setting:', soundEnabled.value ? 'Enabled' : 'Disabled');
}

function toggleBrowserNotifications() {
  if (browserNotificationsEnabled.value) {
    if ('Notification' in window && Notification.permission === 'default') {
      Notification.requestPermission().then(permission => {
        if (permission === 'granted') {
          localStorage.setItem('browser_notifications', 'true');
          console.log('📱 Browser notifications enabled');
        } else {
          browserNotificationsEnabled.value = false;
          console.log('📱 Browser notifications permission denied');
        }
      });
    } else if (Notification.permission === 'denied') {
      browserNotificationsEnabled.value = false;
      console.log('📱 Browser notifications blocked by user');
    } else {
      localStorage.setItem('browser_notifications', 'true');
      console.log('📱 Browser notifications enabled');
    }
  } else {
    localStorage.setItem('browser_notifications', 'false');
    console.log('📱 Browser notifications disabled');
  }
}

function openPropertyCompare() {
  if (!canUsePropertyCompare()) return;
  startPropertyCompare();
  const onListingGrid = route.path === '/alllisting' || route.path === '/my-listing';
  if (!onListingGrid) router.push('/alllisting');
}

function onMobileModuleTabChange(event) {
  const tabId = event?.target?.value;
  if (!tabId) return;
  if (moduleHeaderTabs.value.some((t) => t.id === tabId && t.type === 'compare')) {
    openPropertyCompare();
    return;
  }
  if (moduleHeaderTabs.value.some((t) => t.id === tabId && t.type === 'deal-type')) {
    setActiveDealType(tabId);
    return;
  }
  if (moduleHeaderTabs.value.some((t) => t.id === tabId && t.type === 'marketing-tab')) {
    setActiveMarketingTab(tabId);
    return;
  }
  if (moduleHeaderTabs.value.some((t) => t.id === tabId && t.type === 'event')) {
    setActiveKanbanTab(tabId);
    return;
  }
  const tab = moduleHeaderTabs.value.find((t) => t.id === tabId);
  if (tab?.path) {
    router.push(tab.path);
  }
}

function logout() {
  resetSidebarLayout();

  // Every token source axios/resolveAuthToken() knows how to read from —
  // token, access_token (localStorage + sessionStorage).
  clearAuthToken();

  localStorage.removeItem('user');
  localStorage.removeItem('refreshToken');
  localStorage.removeItem('searchFilters');
  localStorage.removeItem('listingSearchFilters');
  localStorage.removeItem('impersonator_token');
  localStorage.removeItem('impersonator_user');

  // Defensive: expire any auth cookie a server response may have set, since
  // resolveAuthToken() falls back to reading these.
  document.cookie = 'token=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/';
  document.cookie = 'access_token=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/';

  // Per-user kanban board cache (leads.vue) — wipe every cached board so the
  // next person to sign in on this browser never even briefly sees it.
  Object.keys(localStorage)
    .filter((key) => key.startsWith('kanban_leads_stages_cache_v2'))
    .forEach((key) => localStorage.removeItem(key));

  router.push('/sign-in');
}

const showBackButton = computed(() => {
  const hiddenRoutes = ['/kanban', '/kanban_deal'];

  return !hiddenRoutes.some(r => route.path.startsWith(r));
});
</script>

<style scoped>
/* Auto popup shown on login/page load for due, unread announcements. */
.announcement-popup-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.35);
  z-index: 999999;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 16px;
  box-sizing: border-box;
}
.announcement-popup {
  width: min(380px, 100%);
  max-height: 85vh;
  overflow-y: auto;
  background: #fff;
  border-radius: 18px;
  padding: 28px 22px 24px;
  text-align: center;
  box-shadow: 0 24px 60px rgba(15, 23, 42, 0.25);
  box-sizing: border-box;
}
.announcement-popup__icon {
  width: 52px;
  height: 52px;
  margin: 0 auto 14px;
  border-radius: 50%;
  background: #f3ecf7;
  color: var(--color-primary);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 24px;
  flex-shrink: 0;
}
.announcement-popup__title {
  margin: 0 0 8px;
  font-size: 16px;
  font-weight: 700;
  color: #0B0736;
  word-break: break-word;
}
.announcement-popup__desc {
  margin: 0 0 20px;
  font-size: 13px;
  line-height: 1.6;
  color: #4b5563;
  white-space: pre-wrap;
  word-break: break-word;
  text-align: center;
}
.announcement-popup__btn {
  width: 100%;
  max-width: 220px;
  height: 42px;
  padding: 0 20px;
  border: none;
  border-radius: 10px;
  background: var(--gradient-primary) !important;
  color: #ffffff !important;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: background 150ms ease, opacity 100ms ease;
}
.announcement-popup__btn:hover:not(:disabled) {
  background: var(--gradient-primary) !important;
}
.announcement-popup__btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

@media (max-width: 768px) {
  .announcement-popup-overlay {
    padding: 16px;
    align-items: flex-end;
    padding-bottom: max(16px, env(safe-area-inset-bottom));
  }
  .announcement-popup {
    width: 100%;
    max-height: calc(100vh - 32px);
    padding: 22px 16px 18px;
    border-radius: 16px;
  }
  .announcement-popup__icon {
    width: 44px;
    height: 44px;
    margin-bottom: 12px;
    font-size: 20px;
  }
  .announcement-popup__title {
    font-size: 15px;
  }
  .announcement-popup__desc {
    margin-bottom: 16px;
    font-size: 13px;
  }
  .announcement-popup__btn {
    width: 100%;
    max-width: none;
    height: 44px;
  }
}

/* Festive popup shown to a user on their own birthday. */
.birthday-popup-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.45);
  z-index: 10060;
  display: flex;
  align-items: center;
  justify-content: center;
}
.birthday-popup {
  width: min(400px, 92vw);
  background: var(--gradient-primary) !important;
  border-radius: 20px;
  padding: 32px 28px 26px;
  text-align: center;
  box-shadow: 0 28px 70px rgba(15, 23, 42, 0.35);
}
.birthday-popup__emoji {
  font-size: 44px;
  line-height: 1;
  margin: 0 0 14px;
}
.birthday-popup__title {
  margin: 0 0 10px;
  font-size: 20px;
  font-weight: 800;
  color: #fff;
}
.birthday-popup__desc {
  margin: 0 0 22px;
  font-size: 14px;
  line-height: 1.6;
  color: rgba(255, 255, 255, 0.88);
  white-space: pre-wrap;
}
.birthday-popup__btn {
  min-width: 150px;
  height: 44px;
  padding: 0 22px;
  border: none;
  border-radius: 10px;
  background: #fff;
  color: #0B0736;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
  transition: transform 0.15s, box-shadow 0.15s;
}
.birthday-popup__btn:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 10px 24px rgba(0, 0, 0, 0.2);
}
.birthday-popup__btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

/* Glass bar: light surface (system-wide light shell) */
.navbar-header {
  position: relative;
  top: auto;
  left: auto;
  right: auto;
  flex: 0 0 auto;
  width: 100%;
  z-index: 500 !important;
  height: auto;
  min-height: var(--app-topbar-height, 3.75rem);
  margin-bottom: var(--app-header-below-gap, 0.5rem);
  padding: 0.45rem 0.65rem;
  box-sizing: border-box;
  pointer-events: auto;
  display: flex;
  align-items: center;
  overflow: visible;
  border-radius: 14px;
  background: #ffffff !important;
  backdrop-filter: none;
  -webkit-backdrop-filter: none;
  border: 1px solid #e8eaef;
  border-bottom: 1px solid #e8eaef;
  box-shadow: 0 2px 10px rgba(30, 27, 46, 0.06);
}

.navbar-header::before {
  display: none;
}

.navbar-header-toolbar {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  align-items: center;
  width: 100%;
  gap: 0.5rem;
  min-height: 0;
  flex: 1 1 auto;
  padding: 10px 0;
}

.navbar-header--dashboard-home .navbar-header-toolbar {
  padding: 6px 0;
  gap: 0.4rem;
}

.navbar-header--dashboard-home {
  min-height: 0;
}

.navbar-header-toolbar:has(.navbar-birthday-greeting) {
  grid-template-columns: auto minmax(0, max-content) minmax(0, 1fr);
  gap: 0.5rem;
}

.navbar-birthday-greeting {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  max-width: min(280px, 34vw);
  min-width: 0;
  padding: 0.4rem 0.7rem 0.4rem 0.55rem;
  border-radius: 12px;
  background: #ffffff;
  border: 1px solid rgba(201, 162, 39, 0.55);
  box-shadow:
    0 1px 0 rgba(255, 255, 255, 0.9) inset,
    0 4px 14px rgba(11, 7, 54, 0.2),
    0 0 0 1px rgba(11, 7, 54, 0.04);
  pointer-events: none;
  flex-shrink: 0;
}

.navbar-birthday-greeting__emoji {
  flex: 0 0 auto;
  font-size: 14px;
  line-height: 1;
  filter: saturate(1.1);
}

.navbar-birthday-greeting__text {
  display: flex;
  flex-direction: column;
  gap: 0.1rem;
  min-width: 0;
  line-height: 1.2;
}

.navbar-birthday-greeting__title {
  font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
  font-size: 12.5px;
  font-weight: 800;
  letter-spacing: 0.03em;
  text-transform: uppercase;
  color: #0b0736;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.navbar-birthday-greeting__sub {
  font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
  font-size: 10.5px;
  font-weight: 600;
  letter-spacing: 0.01em;
  color: #4b4568;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

@media (max-width: 1200px) {
  .navbar-birthday-greeting {
    max-width: min(220px, 28vw);
  }
}

@media (max-width: 992px) {
  .navbar-birthday-greeting {
    max-width: min(180px, 26vw);
    padding: 0.35rem 0.55rem;
  }

  .navbar-birthday-greeting__title {
    font-size: 11.5px;
  }

  .navbar-birthday-greeting__sub {
    font-size: 10px;
  }
}

@media (max-width: 768px) {
  .navbar-birthday-greeting {
    display: none;
  }
}

.navbar-header-toolbar--home {
  grid-template-columns: minmax(0, auto) minmax(0, 1fr) minmax(0, auto);
}

.navbar-header-center {
  display: flex;
  align-items: center;
  justify-content: center;
  min-width: 0;
  padding: 0 0.5rem;
  pointer-events: auto;
}

/* OIA Abu Dhabi / Dubai branch filter (super admin + #30) */
.navbar-branch-view--right {
  margin-right: 0.25rem;
}

@media (max-width: 768px) {
  .navbar-branch-view--right {
    display: none !important;
  }

  /* Same line as the "Home" title, before it — compact so bell + avatar still fit. */
  .navbar-branch-view--mob-row {
    flex: 0 0 auto;
    max-width: none;
    margin: 0;
    padding: 2px;
    position: relative;
    z-index: 2; /* above the centered title */
  }

  .kanban-mob-toolbar__main--board:has(.navbar-branch-view--mob-row) .kanban-mob-toolbar__actions {
    margin-left: auto;
    flex-shrink: 0;
  }

}

/* Top shortcut menu: CRM, HRM, Accounts, Listings, Learnings */
.top-module-nav {
  display: flex;
  align-items: center;
  gap: 2px;
  padding: 3px;
  border-radius: 999px;
  background: #f4f5f7;
  border: 1px solid #e8eaef;
  box-shadow: none;
  flex-shrink: 0;
  max-width: 100%;
  overflow-x: auto;
  scrollbar-width: none;
}

.top-module-nav::-webkit-scrollbar {
  display: none;
}

.top-module-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 6px 14px;
  border-radius: 999px;
  border: 1px solid transparent;
  color: #4b4568;
  font-size: 12px;
  font-weight: 600;
  line-height: 1.2;
  text-decoration: none;
  white-space: nowrap;
  transition: background 150ms ease, color 150ms ease, border-color 150ms ease, box-shadow 150ms ease, opacity 100ms ease;
}

.top-module-btn:hover {
  color: #ffffff;
  background: var(--gradient-primary);
}

.top-module-btn.active {
  background: var(--gradient-primary) !important;
  color: #ffffff !important;
  border-color: var(--color-primary);
  box-shadow: 0 2px 8px rgba(var(--color-primary-rgb), 0.28);
}

/* Keep active CRM pill highlighted on dashboard */
.navbar-header--dashboard-home .top-module-btn.active {
  background: var(--gradient-primary) !important;
  color: #ffffff !important;
  border-color: var(--color-primary);
  box-shadow: 0 2px 8px rgba(var(--color-primary-rgb), 0.28);
}

.navbar-header--dashboard-home .top-module-btn:hover {
  color: #ffffff;
  background: var(--gradient-primary);
}

.navbar-header--dashboard-home .top-module-btn.active:hover {
  color: #ffffff !important;
  background: var(--gradient-primary) !important;
}

.module-tabs-nav--sub {
  margin-left: 4px;
}

.deals-layout-switch {
  display: inline-flex;
  align-items: center;
  gap: 2px;
  margin-left: 8px;
  padding: 3px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.92);
  border: 1px solid rgba(226, 232, 240, 0.95);
  box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
  flex: 0 0 auto;
}

.deals-layout-switch__btn {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  height: 30px;
  padding: 0 10px;
  border: none;
  border-radius: 999px;
  background: transparent;
  color: #64748b;
  font-size: 12px;
  font-weight: 650;
  letter-spacing: -0.01em;
  cursor: pointer;
  white-space: nowrap;
}

.deals-layout-switch__btn iconify-icon {
  font-size: 14px;
}

.deals-layout-switch__btn.is-active {
  background: var(--gradient-primary);
  color: #fff;
  -webkit-text-fill-color: #fff;
  box-shadow: 0 4px 12px rgba(var(--color-primary-rgb), 0.24);
}

.deals-layout-switch__btn.is-active iconify-icon {
  color: #fff;
}

@media (max-width: 1100px) {
  .deals-layout-switch__label {
    display: none;
  }

  .deals-layout-switch__btn {
    width: 32px;
    padding: 0;
    justify-content: center;
  }
}

.deals-layout-switch--mobile {
  margin-left: 0;
  padding: 2px;
}

.deals-layout-switch--mobile .deals-layout-switch__btn {
  width: 30px;
  height: 30px;
  padding: 0;
  justify-content: center;
}

.navbar-global-search-wrap {
  width: 100%;
  max-width: 520px;
  margin: 0 auto;
}

.navbar-global-search {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
  min-height: 40px;
  padding: 4px 6px 4px 16px;
  border-radius: 999px;
  background: #f3f4f6;
  border: 1px solid #d8d0e4;
}

.navbar-global-search-input {
  flex: 1 1 auto;
  min-width: 0;
  border: none;
  background: transparent;
  color: #1a1528;
  font-size: 13px;
  font-weight: 500;
  outline: none;
}

.navbar-global-search-input::placeholder {
  color: #6b7280;
  opacity: 1;
}

.navbar-global-search-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border: none;
  border-radius: 50%;
  background: transparent;
  color: #6b7280;
  cursor: pointer;
  flex-shrink: 0;
}

.navbar-global-search-btn:hover {
  color: var(--color-primary);
  background: rgba(var(--color-primary-rgb), 0.1);
}

.navbar-settings-btn {
  width: 34px;
  height: 34px;
  border-color: rgba(255, 255, 255, 0.35) !important;
  color: #fff;
}

.navbar-header-left {
  justify-self: start;
  min-width: 0;
  display: flex;
  align-items: center;
  flex: 1 1 auto;
  overflow: hidden;
}

.navbar-header-left-row {
  display: flex;
  align-items: center;
  gap: 0.375rem 0.5rem;
  min-width: 0;
  flex: 1 1 auto;
  flex-wrap: nowrap;
}

.navbar-header-left-row .back-button {
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  padding: 0;
  margin: 0;
}

.navbar-header-right {
  justify-self: end;
  min-width: 0;
  display: flex;
  align-items: center;
  justify-content: flex-end;
  flex-wrap: nowrap;
  gap: 0.375rem;
  position: relative;
  z-index: 2;
  pointer-events: auto;
}

.oia-smart-search-nav {
  flex: none;
  z-index: 3;
}

/* Keep header search crisp above the results overlay */
:global(body.oia-smart-search-open .navbar-header),
:global(body.oia-smart-search-open .navbar-header-right),
:global(body.oia-smart-search-open [data-smart-search-shell]) {
  position: relative;
  z-index: 14050;
}

.navbar-header-back-icon {
  font-size: 1.125rem !important;
  width: 1.125rem;
  height: 1.125rem;
}

.navbar-header-menu-icon {
  font-size: 1.05rem !important;
  width: 1.125rem;
  height: 1.125rem;
}

.navbar-profile-img {
  width: 1.75rem;
  height: 1.75rem;
}

.navbar-create-listing {
  padding: 0.35rem 0.6rem !important;
  min-height: 32px;
  font-size: 0.75rem !important;
  line-height: 1.2;
}

.sidebar-toggle {
  display: flex;
  align-items: center;
  justify-content: center;
  min-width: 36px;
}

.sidebar-mobile-toggle.menu-btn-with-label {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
}

.sidebar-mobile-toggle .menu-btn-label {
  max-width: 0;
  overflow: hidden;
  opacity: 0;
  white-space: nowrap;
  transition: max-width 0.2s ease, opacity 0.2s ease;
  font-size: 0.875rem;
  font-weight: 500;
}

.sidebar-mobile-toggle:hover .menu-btn-label {
  max-width: 200px;
  opacity: 1;
}

.w-40-px {
  width: 32px;
}

.h-40-px {
  height: 32px;
}

.dropdown-menu.show {
  display: block;
  position: absolute;
  top: 100%;
  right: 0;
  left: auto;
  margin-top: 0.5rem;
  z-index: 10050 !important;
}

.hover-text-danger:hover {
  color: #ef4444 !important;
}

.create-property-btn,
.navbar-create-listing {
  background: var(--gradient-primary) !important;
  border: 1px solid var(--color-primary) !important;
  color: #ffffff !important;
  box-shadow: none !important;
}

.create-property-btn:hover,
.navbar-create-listing:hover {
  background: var(--gradient-primary) !important;
  border-color: var(--color-primary) !important;
  color: #ffffff !important;
  transform: none;
  box-shadow: none !important;
}

.create-property-btn {
  padding: 8px 16px;
  font-size: 14px;
  font-weight: 500;
  border-radius: 6px;
  text-decoration: none;
  transition: background 150ms ease, border-color 150ms ease, color 150ms ease, box-shadow 150ms ease, opacity 100ms ease;
}

/* Profile trigger */
.profile-trigger-wrap {
  position: relative;
  z-index: 1;
}

.profile-avatar-btn {
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 0;
  border: none;
  background: transparent;
  cursor: pointer;
  transition: opacity 100ms ease;
}

/* BIG Profile Details panel – match design image (font sizes, spacing, colors) */
.profile-panel-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.45);
  /* Below Bootstrap modals (100600+); above notification portal (10050) */
  z-index: 50000;
  display: flex;
  justify-content: flex-end;
  font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, sans-serif;
}

.profile-panel {
  width: 713px;
  max-width: 95vw;
  height: 100%;
  background: #ffffff;
  box-shadow: -8px 0 32px rgba(0, 0, 0, 0.15);
  border-radius: 12px 0 0 12px;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.profile-panel-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 20px 24px;
  border-bottom: 1px solid #e5e7eb;
  flex-shrink: 0;
  background: #fff;
}

.profile-panel-title {
  margin: 0 !important;
  font-size: 18px !important;
  font-weight: 700 !important;
  color: #111827 !important;
  letter-spacing: -0.01em !important;
  line-height: 1.3 !important;
}

.profile-panel-close {
  width: 36px;
  height: 36px;
  border: none;
  background: transparent;
  color: #6b7280;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: color 0.2s, background 0.2s;
}

.profile-panel-close:hover {
  color: #111827;
  background: #f3f4f6;
}

.profile-panel-close .icon {
  font-size: 20px;
}

.profile-panel-body {
  flex: 1;
  overflow-y: auto;
  padding: 24px;
}

.profile-panel-loading {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  padding: 32px;
  color: #6b7280;
  font-size: 14px;
}

.profile-panel-spinner {
  width: 24px;
  height: 24px;
  border: 2px solid #e5e7eb;
  border-top-color: #2563eb;
  border-radius: 50%;
  animation: profile-spin 0.8s linear infinite;
}

@keyframes profile-spin {
  to { transform: rotate(360deg); }
}

/* Summary card – like design image */
.profile-summary-card {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  padding: 20px;
  background: #f3f4f6;
  border-radius: 12px;
  margin-bottom: 28px;
  border: 1px solid #e5e7eb;
}

.profile-summary-left {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
}

.profile-avatar-wrap {
  position: relative;
  flex-shrink: 0;
}

.profile-summary-avatar {
  width: 56px;
  height: 56px;
  border-radius: 50%;
  object-fit: cover;
}

.profile-avatar-camera {
  position: absolute;
  right: -1px;
  bottom: -1px;
  width: 28px;
  height: 28px;
  background: var(--gradient-primary);
  color: #fff;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 2px solid #f3f4f6;
  cursor: pointer;
}

.profile-avatar-file-input {
  position: absolute;
  opacity: 0;
  width: 0;
  height: 0;
}

.profile-avatar-camera .icon {
  font-size: 20px;
}

.profile-summary-info {
  min-width: 0;
}

.profile-summary-name {
  margin: 0 0 4px;
  font-size: 17px;
  font-weight: 700;
  color: #111827;
  line-height: 1.3;
  letter-spacing: -0.01em;
}

.profile-summary-email,
.profile-summary-role {
  margin: 0 !important;
  font-size: 13px !important;
  color: #6b7280 !important;
  line-height: 1.45 !important;
}

.profile-summary-right {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 6px;
  flex-shrink: 0;
}

.profile-status-row {
  display: flex;
  align-items: center;
  gap: 5px;
}

.profile-status-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: #9ca3af;
}

.profile-status-dot.status-offline {
  background: #ef4444;
}

.profile-status-dot.status-online {
  background: #22c55e;
}

.profile-status-text {
  font-size: 14px;
  color: #6b7280;
  font-weight: 500;
}

.profile-more-btn {
  width: 32px;
  height: 32px;
  border: none;
  background: transparent;
  color: #6b7280;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

.profile-more-btn:hover {
  background: #e5e7eb;
  color: #111827;
}

.profile-more-btn .icon {
  font-size: 20px;
}

.profile-last-active {
  margin: 0;
  font-size: 14px;
  color: #9ca3af;
}

/* Sections – base */
.profile-section {
  margin-bottom: 0;
}

.profile-section-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 14px;
}

/* Contact Information – no blue borders */
.profile-section-contact {
  margin-bottom: 28px;
  padding: 20px 22px;
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
}

.profile-section-contact .profile-section-head {
  margin-bottom: 18px;
}

/* Your Team – no blue borders */
.profile-section-team {
  padding: 20px 22px;
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
}

.profile-section-team .profile-section-head {
  margin-bottom: 16px;
}

.profile-section-title {
  margin: 0 !important;
  font-size: 14px !important;
  font-weight: 600 !important;
  color: #111827 !important;
  letter-spacing: -0.01em !important;
  line-height: 1.3 !important;
}

.profile-section-badge {
  font-size: 12px;
  font-weight: 600;
  color: #6b7280;
  background: #e5e7eb;
  padding: 4px 8px;
  border-radius: 4px;
  letter-spacing: 0.02em;
}

.profile-edit-icon {
  width: 36px;
  height: 36px;
  border: none;
  background: transparent;
  color: #6b7280;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

.profile-edit-icon:hover {
  background: #f3f4f6;
  color: #111827;
}

.profile-edit-icon .icon {
  font-size: 20px;
}

.profile-contact-grid {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  gap: 18px 32px;
}

.profile-contact-two-cols {
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  gap: 18px 32px;
}

.profile-contact-readonly {
  color: #374151;
}

.profile-contact-item {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.profile-contact-label {
  font-size: 12px;
  font-weight: 500;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  line-height: 1.3;
}

.profile-contact-value {
  font-size: 15px;
  color: #111827;
  font-weight: 500;
  line-height: 1.45;
  overflow-wrap: anywhere;
}

.profile-contact-input {
  width: 100%;
  font-size: 15px;
  color: #111827;
  font-weight: 500;
  line-height: 1.45;
  padding: 8px 10px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  background: #fff;
  outline: none;
  transition: border-color 0.2s;
}

.profile-contact-input:focus {
  border-color: #60a5fa;
}

.profile-contact-input::placeholder {
  color: #9ca3af;
}

.profile-contact-actions {
  display: flex;
  align-items: center;
  gap: 8px;
}

.profile-contact-btn {
  padding: 6px 14px;
  font-size: 13px;
  font-weight: 600;
  border-radius: 8px;
  cursor: pointer;
  border: none;
  transition: background 150ms ease, color 150ms ease, opacity 100ms ease;
}

.profile-contact-cancel {
  background: #f3f4f6;
  color: #6b7280;
}

.profile-contact-cancel:hover {
  background: #e5e7eb;
  color: #111827;
}

.profile-contact-save {
  background: #2563eb;
  color: #fff;
}

.profile-contact-save:hover {
  background: #1d4ed8;
}

.profile-phone-link {
  color: #2563eb;
  text-decoration: none;
  font-size: 15px;
  font-weight: 500;
}

.profile-phone-link:hover {
  text-decoration: underline;
}

/* Your Team – 3-column grid, oval pill cards, avatar + name + role, status dot */
.profile-team-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px 12px;
  margin-bottom: 20px;
}

.profile-team-pill {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 999px;
  text-align: left;
  min-width: 0;
}

.profile-team-avatar-wrap {
  position: relative;
  width: 44px;
  height: 44px;
  flex-shrink: 0;
}

.profile-team-avatar {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  object-fit: cover;
}

.profile-team-agent-icon {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  background: #e5e7eb;
  color: #6b7280;
  display: flex;
  align-items: center;
  justify-content: center;
}

.profile-team-agent-icon .icon {
  font-size: 20px;
}

.profile-team-status-dot {
  position: absolute;
  right: 0;
  bottom: 0;
  width: 10px;
  height: 10px;
  border: 2px solid #ffffff;
  border-radius: 50%;
}

.profile-team-status-dot.status-online {
  background: #22c55e;
}

.profile-team-status-dot.status-offline {
  background: #ef4444;
}

.profile-team-status-dot.status-away {
  background: #38bdf8;
}

.profile-team-info {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
  flex: 1;
}

.profile-team-pill .profile-team-name {
  margin: 0;
  font-size: 14px;
  font-weight: 600;
  color: #111827;
  line-height: 1.3;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.profile-team-role {
  margin: 0;
  font-size: 12px;
  color: #6b7280;
  line-height: 1.3;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.profile-team-see-more-wrap {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-top: 4px;
}

.profile-see-more-btn {
  font-size: 14px;
  font-weight: 600;
  color: #2563eb;
  background: none;
  border: none;
  cursor: pointer;
  padding: 6px 0;
  text-align: left;
}

.profile-see-more-btn:hover {
  text-decoration: underline;
}

.profile-show-all-team {
  font-size: 14px;
  font-weight: 600;
  color: #2563eb;
  text-decoration: none;
}

.profile-show-all-team:hover {
  text-decoration: underline;
}

.profile-team-empty {
  margin: 0;
  font-size: 14px;
  color: #6b7280;
  padding: 12px 0;
}

.profile-quick-menu {
  margin-top: 10px;
  padding: 4px;
  border-radius: 12px;
  background: #fff;
  border: 1px solid #e8ecf1;
  box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
}

.profile-quick-menu > :not(:first-child) {
  border-top: 1px solid #f1f5f9;
}

.profile-quick-menu-item {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  border: none;
  border-radius: 8px;
  background: transparent;
  cursor: pointer;
  text-align: left;
  text-decoration: none;
  color: inherit;
  transition: background 150ms ease, opacity 100ms ease;
}

.profile-quick-menu-item:hover {
  background: #f8fafc;
}

.profile-quick-menu-item--logout:hover .profile-quick-menu-label,
.profile-quick-menu-item--logout:hover .profile-quick-menu-icon {
  color: #dc2626;
}

.profile-quick-menu-icon {
  font-size: 16px;
  color: #475569;
  flex-shrink: 0;
}

.profile-quick-menu-label {
  flex: 1;
  font-size: 12px;
  font-weight: 500;
  color: #1e293b;
}

.profile-quick-menu-chevron {
  font-size: 14px;
  color: #94a3b8;
  flex-shrink: 0;
}

/* Panel transition */
.profile-panel-enter-active,
.profile-panel-leave-active {
  transition: opacity 0.25s ease;
}

.profile-panel-enter-active .profile-panel,
.profile-panel-leave-active .profile-panel {
  transition: transform 0.25s ease;
}

.profile-panel-enter-from,
.profile-panel-leave-to {
  opacity: 0;
}

.profile-panel-enter-from .profile-panel,
.profile-panel-leave-to .profile-panel {
  transform: translateX(100%);
}

/* Mobile profile sheet — must follow the base panel rules so it wins on small screens */
@media (max-width: 768px) {
  .profile-panel-backdrop {
    justify-content: stretch;
    align-items: stretch;
    padding: 0;
  }

  .profile-panel {
    width: 100%;
    max-width: 100%;
    height: 100%;
    max-height: 100dvh;
    border-radius: 0;
    box-shadow: none;
  }

  .profile-panel-header {
    position: sticky;
    top: 0;
    z-index: 2;
    padding: max(14px, env(safe-area-inset-top)) 16px 14px;
  }

  .profile-panel-body {
    padding: 16px 16px max(24px, env(safe-area-inset-bottom));
  }

  .profile-summary-card {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr);
    column-gap: 14px;
    row-gap: 12px;
    align-items: center;
    padding: 16px;
    margin-bottom: 16px;
  }

  .profile-summary-left {
    display: contents;
  }

  .profile-avatar-wrap {
    grid-column: 1;
    grid-row: 1;
  }

  .profile-summary-info {
    grid-column: 2;
    grid-row: 1;
    min-width: 0;
  }

  .profile-summary-name,
  .profile-summary-email,
  .profile-summary-role {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .profile-summary-right {
    grid-column: 1 / -1;
    grid-row: 2;
    flex-direction: row;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px 12px;
    width: 100%;
    padding-top: 12px;
    border-top: 1px solid #e5e7eb;
  }

  .profile-last-active {
    margin-left: auto;
    font-size: 12px;
    line-height: 1.4;
    text-align: right;
    white-space: nowrap;
  }

  .profile-section-head {
    gap: 8px;
  }

  .profile-section-badge {
    flex-shrink: 0;
  }

  .profile-section-contact {
    margin-bottom: 16px;
    padding: 16px;
  }

  .profile-section-team {
    padding: 16px;
  }

  .profile-contact-grid,
  .profile-contact-two-cols {
    grid-template-columns: 1fr;
    gap: 14px;
  }

  .profile-contact-label {
    font-size: 11px;
    letter-spacing: 0.03em;
  }

  .profile-contact-value,
  .profile-contact-input {
    font-size: 14px;
    overflow-wrap: anywhere;
  }

  .profile-team-grid {
    grid-template-columns: 1fr;
    gap: 8px;
    margin-bottom: 12px;
  }

  .profile-team-pill {
    border-radius: 14px;
    padding: 8px 12px 8px 8px;
    background: #f9fafb;
  }

  .profile-quick-menu {
    margin-top: 16px;
  }

  .profile-quick-menu-item {
    min-height: 48px;
    padding: 12px 14px;
  }

  .profile-quick-menu-label {
    font-size: 14px;
  }
}

@media (max-width: 768px) {
  .sidebar-mobile-toggle {
    display: none !important;
  }
}

/* ========== KANBAN / MODULE TABS ========== */
.module-tabs-nav,
.kanban-tabs-nav {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 0 4px;
  flex: 1 1 auto;
  min-width: 0;
  flex-wrap: nowrap;
  overflow-x: auto;
  scrollbar-width: none;
  -webkit-overflow-scrolling: touch;
}

.module-tabs-nav::-webkit-scrollbar,
.kanban-tabs-nav::-webkit-scrollbar {
  display: none;
}

.module-tab-btn,
.kanban-tab-btn {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 6px 14px;
  background: #ffffff;
  border: 1px solid #e8e6ee;
  border-radius: 999px;
  color: #6b7280;
  font-size: 12px;
  font-weight: 600;
  line-height: 1.2;
  cursor: pointer;
  transition:
    color 150ms ease,
    background 150ms ease,
    border-color 150ms ease,
    box-shadow 150ms ease,
    opacity 100ms ease;
  text-decoration: none;
  white-space: nowrap;
}

.module-tab-btn:hover,
.kanban-tab-btn:hover {
  color: var(--color-primary);
  background: #faf5ff;
  border-color: var(--color-purple-light);
}

/* Unified pill highlight — no underline (CRM, Listings, Settings, Agents) */
.module-tab-btn.active,
.kanban-tab-btn.active {
  color: #ffffff !important;
  background: var(--gradient-primary) !important;
  border-color: var(--color-primary);
  box-shadow: 0 2px 8px rgba(var(--color-primary-rgb), 0.22);
}

.module-tab-count {
  margin-left: 6px;
  min-width: 18px;
  height: 18px;
  padding: 0 5px;
  border-radius: 999px;
  background: #f59e0b;
  color: #1e1b2e;
  font-size: 10px;
  font-weight: 800;
  line-height: 18px;
  text-align: center;
  font-variant-numeric: tabular-nums;
}

.module-tab-btn.active .module-tab-count {
  background: #fff;
  color: #581c87;
}

.active-indicator {
  display: none;
}

/* Kanban Search */
.kanban-search-wrapper {
  position: relative;
}

.search-trigger {
  display: flex;
  align-items: center;
  gap: 8px;
  background: rgba(255, 255, 255, 0.15);
  border-radius: 999px;
  padding: 6px 16px;
  cursor: pointer;
  transition: background 150ms ease, border-color 150ms ease, opacity 100ms ease;
  border: 1px solid rgba(255, 255, 255, 0.2);
}

.search-trigger:hover {
  background: rgba(255, 255, 255, 0.25);
  border-color: rgba(255, 255, 255, 0.4);
}

.search-icon {
  font-size: 18px;
  color: rgba(255, 255, 255, 0.9);
}

.search-placeholder {
  font-size: 13px;
  color: rgba(255, 255, 255, 0.8);
  font-weight: 500;
}

.search-badge {
  background: var(--gradient-primary);
  color: white;
  font-size: 10px;
  font-weight: bold;
  border-radius: 999px;
  padding: 2px 8px;
  margin-left: 4px;
}

/* Kanban Create Button — match tab color var(--color-primary) */
.btn-create-new {
    padding: .35rem .6rem !important;
    min-height: 32px;
    font-size: .75rem !important;
    line-height: 1.2;
    font-weight: 500;
    border-radius: 6px;
    text-decoration: none;
    transition: background 150ms ease, border-color 150ms ease, color 150ms ease, box-shadow 150ms ease, opacity 100ms ease;
    background: var(--gradient-primary) !important;
    border: 1px solid var(--color-primary) !important;
    color: #ffffff !important;
    box-shadow: none !important;
}

.btn-create-new:hover {
  background: var(--gradient-primary-hover) !important;
  border-color: var(--color-primary-hover) !important;
  color: #ffffff !important;
  transform: none;
}

.btn-create-new-text {
  font-size: 13px;
  font-weight: 600;
  color: #ffffff;
}

.btn-create-new-icon {
  color: #ffffff;
  font-size: 16px;
}

/* Leads nav: icon-only controls */
.navbar-header-right--icons :deep(.op-entry__label) {
  display: none;
}

.navbar-header-right--icons :deep(.op-entry) {
  width: 34px;
  padding: 0;
}

/* Search Modal */

/* Mobile responsive */
@media (max-width: 768px) {
  .top-module-nav {
    display: none;
  }

  .navbar-global-search-wrap {
    display: none;
  }

  .navbar-header:not(.navbar-header--dashboard-home) .navbar-header-center {
    display: none;
  }
  
  .search-placeholder {
    display: none;
  }
  
  .btn-create-new-text {
    display: none;
  }
  
  .btn-create-new {
    padding: 6px 10px;
  }
}
/* ========== SEARCH INPUT STYLES (same as Kanban) ========== */
.search-area-column {
    align-items: flex-end;
    position: relative;
    z-index: 501;
}

/* Whenever a real app modal (Create Lead/Deal, Add Stage, Settings, ...) — or one of
   this app's custom Teleported overlay modals, e.g. StageChangeReasonModal.vue's
   `.stage-reason-modal-overlay` / `.stage-change-modal-overlay` — is open, this search
   box must never win a click/keystroke meant for that modal's own fields — it sits in
   the persistent navbar, so it can end up stacked above a modal's content depending on
   where that modal renders in the page. Making it non-interactive while any such
   overlay exists lets clicks pass through to the modal underneath instead of
   opening/filling the search popup and refiltering the board behind it. */
body:has(.modal.show, [class*="modal-overlay"], .complete-fields-overlay, .date-time-picker-overlay, .lead-bulk-overlay, .deal-field-settings-overlay) .search-area-column {
    pointer-events: none;
}

.lead-search-dropdown-outer--teleport {
    pointer-events: auto;
}

.lead-search-dropdown-outer--teleport :deep(.lead-search-dropdown-panel) {
    position: relative;
    z-index: 15000;
    box-shadow: 0 16px 48px rgba(11, 7, 54, 0.28);
}

.search-wrapper {
    background: #f3f4f6;
    border: 1px solid #d8d0e4;
    border-radius: 999px;
    height: 38px;
    min-height: 38px;
    gap: 4px;
    padding: 4px 10px 4px 8px;
    display: flex;
    align-items: center;
    flex-wrap: nowrap;
    width: max-content;
    max-width: 900px;
    min-width: 460px;
    backdrop-filter: none;
    -webkit-backdrop-filter: none;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.9);
    transition: max-width 0.35s cubic-bezier(0.25, 0.1, 0.25, 1), min-width 0.35s cubic-bezier(0.25, 0.1, 0.25, 1), border-color 0.2s ease, background 0.2s ease;
    cursor: text;
}

.search-wrapper:hover,
.search-wrapper:focus-within {
    background: #eeeff3;
    border-color: #c4b5d9;
}

.search-wrapper-expanded {
    max-width: 1080px;
    min-width: 560px;
}

.search-wrapper-tall {
    max-width: 760px;
    min-width: 620px;
}

.search-filters-pills {
    flex: 1 1 0;
    min-width: 0;
    gap: 6px 8px;
    flex-wrap: nowrap;
    overflow: hidden;
}

.search-tag {
    background: #fff7e6;
    border: 1px solid #f5d48a;
    border-radius: 999px;
    padding: 3px 8px;
    font-size: 11px;
    font-weight: 600;
    color: #78350f !important;
    -webkit-text-fill-color: #78350f !important;
    white-space: nowrap;
    width: fit-content;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.12);
}

.search-tag-more {
    flex-shrink: 0;
}

.search-tag-more-text {
    cursor: pointer;
    user-select: none;
}

.close-tag-icon {
    font-size: 12px;
    cursor: pointer;
    color: #78350f;
    background: rgba(251, 191, 36, 0.85);
    border-radius: 50%;
    width: 16px;
    height: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.search-icon-btn,
.search-filter-btn,
.search-clear-btn {
    flex-shrink: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    padding: 0;
    margin: 0;
    border: none;
    border-radius: 50%;
    background: transparent;
    color: #6b7280;
    font-size: 16px;
    line-height: 1;
    cursor: pointer;
    -webkit-appearance: none;
    appearance: none;
    transition: color 150ms ease, background 150ms ease, opacity 100ms ease;
}

.search-filter-btn {
    background: rgba(var(--color-primary-rgb), 0.08);
    color: var(--color-primary);
}

.search-icon-btn:hover,
.search-filter-btn:hover,
.search-clear-btn:hover {
    color: var(--color-primary);
    background: rgba(var(--color-primary-rgb), 0.12);
}

.search-input-container {
    color: #4b4568;
    height: 28px;
    min-height: 28px;
    display: flex;
    align-items: center;
    flex: 1 1 auto;
    min-width: 200px;
    width: 100%;
    max-width: 100%;
    position: relative;
    transition: min-width 0.35s cubic-bezier(0.25, 0.1, 0.25, 1), max-width 0.35s cubic-bezier(0.25, 0.1, 0.25, 1);
}

.search-input-spinner {
    position: absolute;
    right: 8px;
    width: 14px;
    height: 14px;
    border-radius: 50%;
    border: 2px solid rgba(var(--color-primary-rgb), 0.2);
    border-top-color: var(--color-primary);
    animation: search-spin 0.7s linear infinite;
    pointer-events: none;
}

.search-input--loading {
    padding-right: 28px !important;
}

@keyframes search-spin {
    to { transform: rotate(360deg); }
}

.search-input-container-tall {
    min-width: 320px;
    max-width: 100%;
}

.search-input {
    width: 100%;
    font-size: 13px;
    font-weight: 500;
    color: #1a1528 !important;
    padding: 0 4px !important;
    height: 100% !important;
    min-height: 24px;
    border: none !important;
    outline: none !important;
    background: transparent !important;
    box-shadow: none !important;
}

.search-input-container :deep(input)::placeholder,
.search-input-container :deep(.form-control)::placeholder,
.search-input::placeholder {
    color: #6b7280 !important;
    font-size: 12px !important;
    font-weight: 400 !important;
    letter-spacing: -0.01em;
    line-height: 1.25;
    opacity: 1 !important;
}

.search-input--has-selection {
    color: var(--color-primary) !important;
    font-weight: 600;
}

.search-wrapper-has-selection {
    border-color: #c4b5d9 !important;
    background: #efeaf7 !important;
}

/* Search Modal Styles */
.kanban-search-modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.3);
    z-index: 99999;
    display: flex;
    align-items: flex-start;
    justify-content: center;
    padding-top: 80px;
}

.kanban-search-modal {
    width: 600px;
    max-width: 90vw;
    background: white;
    border-radius: 16px;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
    overflow: hidden;
}

/* Mobile responsive */
@media (max-width: 768px) {
    .search-wrapper {
        min-width: 180px;
    }
    
    .search-filters-pills {
        display: none;
    }
    
    .search-input-container {
        max-width: 120px;
    }
    
    .search-placeholder {
        display: none;
    }
    
    .btn-create-new-text {
        display: none;
    }
    
    .btn-create-new {
        padding: 6px 10px;
    }
    
    .lead-search-dropdown-outer--teleport {
        left: 12px !important;
        right: 12px !important;
        width: calc(100vw - 24px) !important;
        max-width: calc(100vw - 24px) !important;
    }

    .lead-search-dropdown-outer--teleport.lead-search-dropdown-outer--mobile-sheet {
        position: fixed !important;
        top: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        left: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        height: 100dvh !important;
        max-height: 100dvh !important;
        z-index: 15000 !important;
        margin: 0 !important;
        padding: 0 !important;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        background: #fff;
    }

    .lead-search-dropdown-outer--mobile-sheet {
        animation: lead-search-sheet-in 0.22s ease;
    }
}

@keyframes lead-search-sheet-in {
    from {
        opacity: 0;
        transform: translateY(18px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}
.action-icon-btn {
 background: #f4f5f7;
    border: 1px solid #e8eaef !important;
    backdrop-filter: none;
    -webkit-backdrop-filter: none;
    transition: background 150ms ease, border-color 150ms ease, color 150ms ease, box-shadow 150ms ease, opacity 100ms ease;
    color: #4b4568;
}

.action-icon-btn:hover {
    background: var(--gradient-primary);
    border-color: var(--color-purple-light) !important;
    color: #ffffff;
}

.action-icon-btn:focus {
    outline: none !important;
    box-shadow: none !important;
}

:deep(.action-icon-btn-dropdown .action-icon-btn) {
        color: #4b4568 !important;
}

.radius-circle {
    border-radius: 50%;
}

.module-tab-select {
  display: none;
  flex: 1 1 auto;
  min-width: 0;
  max-width: 148px;
  height: 36px;
  min-height: 36px;
  padding: 0 28px 0 10px;
  border-radius: 10px;
  border: 1px solid rgba(255, 255, 255, 0.28);
  background: rgba(11, 7, 54, 0.55);
  color: #fff;
  font-size: 12px;
  font-weight: 600;
  font-family: Montserrat, Inter, system-ui, sans-serif;
  line-height: 36px;
  box-sizing: border-box;
  appearance: none;
  -webkit-appearance: none;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='2'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: right 8px center;
  cursor: pointer;
}

/* Mobile module toolbar (Kanban + Listings) hidden on desktop */
.mob-module-toolbar,
.kanban-mob-toolbar {
  display: none;
}

@media (max-width: 768px) {
  #app {
    --app-topbar-height: 5.5rem;
  }

  .navbar-header {
    min-height: var(--app-topbar-height, 5.5rem);
    height: auto;
    padding: 6px 8px;
    border-radius: 14px;
  }

  .navbar-header-toolbar {
    grid-template-columns: 1fr;
    grid-template-rows: auto auto;
    gap: 6px;
    align-items: stretch;
  }

  .navbar-header-left,
  .navbar-header-right {
    justify-self: stretch;
    width: 100%;
  }

  .navbar-header-left-row {
    flex-wrap: nowrap;
    gap: 6px;
  }

  .module-tab-select {
    display: block;
    max-width: none;
    height: 44px;
    min-height: 44px;
    line-height: 44px;
    padding: 0 40px 0 16px;
    border-radius: 14px;
    border: 1px solid rgba(255, 255, 255, 0.18);
    background: linear-gradient(180deg, rgba(255, 255, 255, 0.14) 0%, rgba(255, 255, 255, 0.06) 100%);
    font-size: 15px;
    font-weight: 700;
    letter-spacing: 0.02em;
    box-shadow:
      inset 0 1px 0 rgba(255, 255, 255, 0.12),
      0 2px 10px rgba(0, 0, 0, 0.18);
  }

  .module-tabs-nav--hide-on-mobile {
    display: none !important;
  }

  .module-tabs-nav:not(.module-tabs-nav--hide-on-mobile) {
    flex: 1 1 auto;
    min-width: 0;
    overflow-x: auto;
    scroll-snap-type: x proximity;
    padding-bottom: 2px;
  }

  .module-tab-btn,
  .kanban-tab-btn {
    flex: 0 0 auto;
    scroll-snap-align: start;
    min-height: 36px;
    padding: 8px 12px;
    font-size: 12px;
  }

  .navbar-header-right {
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: 6px;
  }

  .search-area-column {
    order: 10;
    width: 100%;
    max-width: 100%;
    align-items: stretch !important;
  }

  .search-wrapper {
    width: 100%;
    max-width: 100%;
    min-width: 0;
    min-height: 40px;
    height: 40px;
  }

  .search-input-container {
    max-width: none;
    flex: 1 1 auto;
  }

  .search-icon-btn,
  .search-filter-btn,
  .search-clear-btn {
    min-width: 36px;
    min-height: 36px;
  }

  .btn-create-new,
  .action-icon-btn,
  .profile-avatar-btn {
    min-width: 40px;
    min-height: 40px;
  }

  .navbar-create-listing {
    min-height: 40px;
  }

  /* Kanban mobile only — compact header (Leads row + search) */
  .navbar-header.navbar-header--kanban-mobile {
    --app-topbar-height: 6rem;
    min-height: var(--app-topbar-height);
    padding: 8px 10px 10px;
    border-radius: 0;
    left: 0;
    right: 0;
  }

  .navbar-header.navbar-header--kanban-mobile .navbar-header-toolbar {
    display: flex;
    flex-direction: column;
    grid-template-columns: unset;
    grid-template-rows: unset;
    gap: 8px;
  }

  .navbar-header.navbar-header--mobile-compact .mob-module-toolbar,
  .navbar-header.navbar-header--kanban-mobile .mob-module-toolbar {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 8px;
    width: 100%;
    min-width: 0;
  }

  .navbar-header.navbar-header--mobile-compact:not(.navbar-header--kanban-mobile) {
    --app-topbar-height: 4rem;
    min-height: var(--app-topbar-height);
    padding: 8px 12px;
    border-radius: 0;
    left: 0;
    right: 0;
  }

  .navbar-header.navbar-header--mobile-compact:not(.navbar-header--kanban-mobile) .navbar-header-toolbar {
    display: flex;
    flex-direction: column;
    grid-template-columns: unset;
    grid-template-rows: unset;
    gap: 0;
  }

  .navbar-header.navbar-header--mobile-compact:not(.navbar-header--kanban-mobile) .mob-module-toolbar {
    gap: 0;
  }

  .mob-module-title {
    display: flex;
    align-items: center;
    width: 100%;
    min-height: 44px;
    padding: 0 16px;
    border-radius: 14px;
    border: 1px solid rgba(255, 255, 255, 0.18);
    background: linear-gradient(180deg, rgba(255, 255, 255, 0.14) 0%, rgba(255, 255, 255, 0.06) 100%);
    color: var(--color-primary);
    font-size: 15px;
    font-weight: 700;
    font-family: Montserrat, Inter, system-ui, sans-serif;
    letter-spacing: 0.02em;
    line-height: 1.2;
    box-shadow:
      inset 0 1px 0 rgba(255, 255, 255, 0.12),
      0 2px 10px rgba(0, 0, 0, 0.18);
    box-sizing: border-box;
  }

  .kanban-mob-toolbar__main {
    display: flex;
    align-items: center;
    gap: 8px;
    width: 100%;
    min-width: 0;
  }

  .mob-header-menu {
    flex-shrink: 0;
    width: 40px;
    height: 40px;
    min-width: 40px;
    min-height: 40px;
    border: none;
    border-radius: 10px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(255, 255, 255, 0.12);
    color: var(--color-primary);
    font-size: 22px;
    cursor: pointer;
    transition: background 150ms ease;
  }

  .mob-header-menu:active {
    background: rgba(255, 255, 255, 0.22);
  }

  .mob-header-back {
    flex-shrink: 0;
    width: 40px;
    height: 40px;
    min-width: 40px;
    min-height: 40px;
    border: none;
    border-radius: 50%;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(255, 255, 255, 0.12);
    color: var(--color-primary);
    font-size: 24px;
    cursor: pointer;
    transition: background 150ms ease;
  }

  .mob-header-back:active {
    background: rgba(255, 255, 255, 0.22);
  }

  .kanban-mob-lead-select-wrap--detail {
    flex: 1;
    min-width: 0;
  }

  .kanban-mob-lead-select-wrap--detail::after {
    display: none;
  }

  .mob-module-title--detail {
    justify-content: flex-start;
    min-height: 40px;
    padding: 0 12px;
    border: none;
    background: transparent;
    box-shadow: none;
    font-size: 16px;
    font-weight: 700;
  }

  .kanban-mob-lead-select-wrap {
    flex: 1 1 auto;
    min-width: 0;
    display: flex;
    align-items: center;
    position: relative;
  }

  .kanban-mob-lead-select-wrap:not(.kanban-mob-lead-select-wrap--title)::after {
    content: '';
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    width: 0;
    height: 0;
    border-left: 5px solid transparent;
    border-right: 5px solid transparent;
    border-top: 6px solid rgba(255, 255, 255, 0.92);
    pointer-events: none;
  }

  .kanban-mob-lead-select {
    width: 100%;
    min-width: 0;
    height: 44px;
    min-height: 44px;
    padding: 0 40px 0 16px;
    border-radius: 14px;
    border: 1px solid rgba(255, 255, 255, 0.18);
    background: linear-gradient(180deg, rgba(255, 255, 255, 0.14) 0%, rgba(255, 255, 255, 0.06) 100%);
    color: var(--color-primary);
    font-size: 16px;
    font-weight: 700;
    font-family: Montserrat, Inter, system-ui, sans-serif;
    letter-spacing: 0.02em;
    line-height: 44px;
    box-sizing: border-box;
    appearance: none;
    -webkit-appearance: none;
    background-image: none;
    box-shadow:
      inset 0 1px 0 rgba(255, 255, 255, 0.12),
      0 2px 10px rgba(0, 0, 0, 0.18);
    cursor: pointer;
    transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
  }

  .kanban-mob-lead-select:focus {
    outline: none;
    border-color: rgba(183, 148, 246, 0.65);
    box-shadow:
      inset 0 1px 0 rgba(255, 255, 255, 0.14),
      0 0 0 3px rgba(var(--color-primary-rgb), 0.35);
  }

  .kanban-mob-lead-select option {
    font-weight: 600;
    color: #0b0736;
    background: #fff;
    padding: 10px;
  }

  .kanban-mob-toolbar__actions {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
  }

  .lead-board-id {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 0;
    padding: 0;
    border: 0;
    background: transparent;
    color: #111111;
    cursor: pointer;
  }

  .lead-board-id__avatar {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    object-fit: cover;
    flex-shrink: 0;
    background: var(--gradient-primary) !important;
  }

  .lead-board-id__avatar--letter {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #fff !important;
    -webkit-text-fill-color: #fff;
    font-size: 12px;
    font-weight: 700;
  }

  .lead-board-id__name {
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    color: #111111;
    font-size: 15px;
    font-weight: 700;
    letter-spacing: -0.03em;
    line-height: 1.1;
  }

  .lead-board-add {
    height: 30px;
    padding: 0 10px;
    border: 0;
    border-radius: 10px;
    /* Theme purple — same as the desktop "Create New" button. */
    background: var(--gradient-primary) !important;
    color: #ffffff !important;
    -webkit-text-fill-color: #ffffff !important;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: -0.02em;
    white-space: nowrap;
    cursor: pointer;
    transition: transform 100ms ease, opacity 100ms ease;
  }

  .lead-board-add:active {
    transform: scale(0.97);
  }

  .lead-board-switch {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    padding: 0;
    border-radius: 10px;
    border: 1px solid #ececef;
    background: #ffffff;
    color: var(--color-primary);
    font-size: 15px;
    cursor: pointer;
  }

  /* "Leads ▾" pill: same look as the dropdown page title, sized for the busy lead header. */
  .lead-board-switch.lead-board-switch--pill {
    flex: 0 0 auto;
    width: auto;
    gap: 5px;
    padding: 0 8px 0 12px;
    border: 1px solid #e7dcfa;
    border-radius: 999px;
    background: linear-gradient(180deg, #faf7ff 0%, #f1eafd 100%);
    box-shadow: 0 1px 2px rgba(42, 16, 72, 0.05), 0 2px 8px rgba(42, 16, 72, 0.04);
    color: #1a1528;
    font-size: 14px;
    font-weight: 700;
    letter-spacing: -0.01em;
    white-space: nowrap;
  }

  /* No Lead Pool access: plain label, nothing to open. */
  .lead-board-switch.lead-board-switch--static {
    padding: 0 12px;
    cursor: default;
  }

  .lead-board-switch--pill .lead-board-switch__chev {
    width: 14px;
    height: 14px;
    font-size: 14px;
  }

  .lead-board-switch--pill[aria-expanded='true'] .lead-board-switch__chev {
    transform: rotate(180deg);
  }

  .navbar-header--lead-board .kanban-mob-notification :deep(.notification-bell-btn) {
    width: 30px;
    height: 30px;
    border-radius: 10px;
    border: 1px solid #ececef;
    background: #ffffff;
    color: var(--color-primary);
    box-shadow: none;
  }

  .navbar-header--lead-board .kanban-mob-search-glyph {
    left: auto;
    right: 10px;
    color: var(--color-primary);
  }

  .navbar-header--lead-board .kanban-mob-search-field input {
    padding-left: 14px !important;
    padding-right: 34px !important;
    font-size: 12px !important;
  }

  .navbar-header--lead-board .kanban-mob-search-field :deep(input)::placeholder,
  .navbar-header--lead-board .kanban-mob-search-field :deep(.form-control)::placeholder,
  .navbar-header--lead-board .kanban-mob-search-field .search-input::placeholder,
  .kanban-mob-search-row .search-input-container :deep(input)::placeholder,
  .kanban-mob-search-row .search-input::placeholder {
    font-size: 11px !important;
    font-weight: 400 !important;
  }

  .kanban-mob-create {
    flex-shrink: 0;
    width: 40px;
    height: 40px;
    min-width: 40px;
    min-height: 40px;
    border: none;
    border-radius: 50%;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: var(--gradient-primary);
    color: var(--color-on-primary);
    font-size: 20px;
    box-shadow: 0 2px 8px rgba(var(--color-primary-rgb), 0.45);
    cursor: pointer;
  }

  .kanban-mob-icon-btn {
    flex-shrink: 0;
    width: 38px;
    height: 38px;
    min-width: 38px;
    min-height: 38px;
    border-radius: 50%;
    border: 1px solid rgba(255, 255, 255, 0.28);
    background: rgba(255, 255, 255, 0.12);
    color: var(--color-primary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    font-size: 18px;
    cursor: pointer;
  }

  .kanban-mob-profile-btn {
    width: 38px;
    height: 38px;
    min-width: 38px;
    min-height: 38px;
    padding: 0;
    border: 2px solid rgba(255, 255, 255, 0.4);
    border-radius: 50%;
    overflow: hidden;
    background: rgba(255, 255, 255, 0.15);
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }

  .kanban-mob-profile-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
  }

  .kanban-mob-toolbar__search .search-area-column {
    width: 100%;
    max-width: 100%;
    align-items: stretch !important;
  }

  .kanban-mob-toolbar__search .search-wrapper {
    width: 100%;
    min-height: 40px;
    height: 40px;
    border-radius: 12px;
    padding: 0 8px;
    gap: 6px;
  }

  .kanban-mob-toolbar__search .search-input-container {
    max-width: none;
    flex: 1 1 auto;
    min-width: 0;
  }

  .kanban-mob-toolbar__search .search-input-container :deep(input)::placeholder,
  .kanban-mob-toolbar__search .search-input::placeholder {
    font-size: 10px !important;
  }

  .kanban-mob-toolbar__search .search-filters-pills {
    flex: 1 1 auto;
    min-width: 0;
    overflow-x: auto;
    scrollbar-width: none;
  }

  .kanban-mob-toolbar__search .search-filters-pills::-webkit-scrollbar {
    display: none;
  }

  .kanban-mob-toolbar__search .search-wrapper-has-filters {
    padding-inline: 6px 4px;
  }

  .kanban-mob-toolbar__search .search-filter-btn {
    display: inline-flex !important;
  }

  .navbar-header.navbar-header--kanban-mobile :deep(.notification-bell-wrap) {
    flex-shrink: 0;
  }

  .kanban-mob-toolbar__main--board {
    position: relative;
    min-height: 44px;
  }

  .kanban-mob-toolbar__main--board .mob-header-back {
    position: relative;
    z-index: 2;
  }

  .kanban-mob-toolbar__main--board .kanban-mob-toolbar__actions {
    margin-left: auto;
    position: relative;
    z-index: 2;
  }

  .kanban-mob-lead-select-wrap--title {
    position: absolute;
    left: 50%;
    top: 50%;
    transform: translate(-50%, -50%);
    width: auto;
    flex: none;
    justify-content: center;
    pointer-events: none;
    z-index: 1;
  }

  /* The dropdown pill is wider than a plain title: centred on the screen it ran into the
     right-hand icons. Keep it in the row instead, centred in the space between the back
     button and the icons, with a gap on both sides. */
  .kanban-mob-lead-select-wrap--title:has(.kanban-mob-title-btn--menu) {
    position: static;
    transform: none;
    flex: 1 1 auto;
    min-width: 0;
    display: flex;
    margin: 0 10px;
  }

  .kanban-mob-lead-select-wrap--title .kanban-mob-title-btn--menu {
    max-width: 100%;
  }

  .kanban-mob-lead-select-wrap--title::before,
  .kanban-mob-lead-select-wrap--title::after {
    display: none !important;
    content: none !important;
  }

  .kanban-mob-title-btn {
    pointer-events: auto;
    border: none;
    background: transparent;
    padding: 6px 12px;
    margin: 0;
    max-width: min(48vw, 210px);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 18px;
    font-weight: 700;
    line-height: 1.2;
    letter-spacing: -0.02em;
    color: #1a1528;
    font-family: Inter, Montserrat, system-ui, sans-serif;
    cursor: pointer;
    transition: opacity 100ms ease, color 140ms ease;
  }

  .kanban-mob-title-btn:hover:not(.kanban-mob-title-btn--static) {
    color: var(--color-primary);
  }

  .kanban-mob-title-btn:active {
    opacity: 0.7;
  }

  .kanban-mob-title-btn--static {
    display: inline-flex;
    align-items: center;
    pointer-events: none;
    max-width: min(52vw, 220px);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .kanban-mob-title-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 0;
  }

  /* Title that opens the view menu: tinted pill + chevron so it reads as a dropdown. */
  .kanban-mob-title-btn--menu {
    gap: 5px;
    height: 30px;
    padding: 0 8px 0 12px;
    font-size: 14px;
    letter-spacing: -0.01em;
    border-radius: 999px;
    border: 1px solid #e7dcfa;
    background: linear-gradient(180deg, #faf7ff 0%, #f1eafd 100%);
    box-shadow: 0 1px 2px rgba(42, 16, 72, 0.05), 0 2px 8px rgba(42, 16, 72, 0.04);
  }

  .kanban-mob-title-chev {
    flex: 0 0 auto;
    display: inline-grid;
    place-items: center;
    width: 14px;
    height: 14px;
    color: var(--color-primary, #6d28d9);
    opacity: 0.85;
    font-size: 14px;
    transition: transform 200ms ease;
  }

  .kanban-mob-title-btn--menu[aria-expanded='true'] .kanban-mob-title-chev {
    transform: rotate(180deg);
  }

  .mob-nav-title-slot {
    display: grid;
    min-width: 0;
    max-width: 100%;
  }

  .mob-nav-title {
    grid-area: 1 / 1;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .mob-nav-title-enter-active,
  .mob-nav-title-leave-active {
    transition:
      opacity 320ms ease,
      transform 480ms cubic-bezier(0.22, 1.25, 0.36, 1);
  }

  .mob-nav-title-enter-from {
    opacity: 0;
    transform: translate3d(0, 5px, 0);
  }

  .mob-nav-title-leave-to {
    opacity: 0;
    transform: translate3d(0, -5px, 0);
  }

  .kanban-mob-search-row {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    min-width: 0;
  }

  .kanban-mob-search-grid {
    position: relative;
    flex: 0 0 40px;
    width: 40px;
    height: 40px;
    border: 1px solid #ece7f2;
    border-radius: 50%;
    background: #ffffff;
    color: var(--color-primary);
    box-shadow: 0 4px 12px rgba(115, 62, 135, 0.08);
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }

  .kanban-mob-search-grid iconify-icon {
    color: var(--color-primary) !important;
    font-size: 18px;
  }

  .kanban-mob-search-grid__count {
    position: absolute;
    top: -4px;
    right: -4px;
    min-width: 16px;
    height: 16px;
    padding: 0 4px;
    border-radius: 999px;
    background: var(--gradient-primary);
    color: #ffffff;
    -webkit-text-fill-color: #ffffff;
    font-size: 10px;
    font-weight: 700;
    line-height: 16px;
    text-align: center;
  }

  .kanban-mob-search-row .search-wrapper {
    flex: 1 1 auto;
    min-width: 0;
  }

  .kanban-mob-search-field {
    position: relative;
  }

  .kanban-mob-search-glyph {
    position: absolute;
    left: auto;
    right: 2px;
    top: 50%;
    transform: translateY(-50%);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
    color: var(--color-primary);
    font-size: 18px;
    pointer-events: none;
  }

  .kanban-mob-search-row .search-wrapper,
  .kanban-mob-search-row .search-wrapper-expanded {
    width: 100% !important;
    min-width: 0 !important;
    max-width: none !important;
    flex: 1 1 auto;
  }

  .kanban-mob-search-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    width: 100%;
    margin-top: 8px;
  }

  .kanban-mob-search-chip {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    max-width: 100%;
    min-height: 26px;
    margin: 0;
    padding: 3px 8px 3px 10px;
    border: 1px solid #f3e2b0;
    border-radius: 999px;
    background: #fff8e8;
    color: #7a5b12;
    font-size: 11px;
    font-weight: 600;
    line-height: 1.2;
    text-align: left;
    cursor: pointer;
  }

  .kanban-mob-search-chip__label {
    color: #a16207;
    font-weight: 700;
  }

  .kanban-mob-search-chip__value {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    max-width: 140px;
    color: #3f3a2a;
    font-weight: 600;
  }

  .kanban-mob-search-chip iconify-icon {
    flex-shrink: 0;
    font-size: 12px;
    color: #b45309;
  }

  .kanban-switch-root {
    position: fixed;
    inset: 0;
    z-index: 12080;
  }

  .kanban-switch-backdrop {
    position: absolute;
    inset: 0;
    border: none;
    padding: 0;
    background: rgba(26, 21, 40, 0.08);
  }

  .kanban-switch-card {
    position: absolute;
    top: 60px;
    left: 50%;
    transform: translateX(-50%);
    min-width: 176px;
    max-width: min(220px, calc(100vw - 48px));
    padding: 4px;
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.98);
    border: 1px solid #eee8f6;
    box-shadow: 0 12px 28px rgba(42, 16, 72, 0.14), 0 2px 6px rgba(42, 16, 72, 0.06);
    animation: kanban-switch-in 0.18s ease;
  }

  /* Small pointer at the top, towards the title that opened the menu. */
  .kanban-switch-card::before {
    content: '';
    position: absolute;
    top: -6px;
    left: 50%;
    width: 10px;
    height: 10px;
    background: #fff;
    border-left: 1px solid #eee8f6;
    border-top: 1px solid #eee8f6;
    border-radius: 2px 0 0 0;
    transform: translateX(-50%) rotate(45deg);
  }

  /* Leads page: the "Leads ▾" pill sits on the left, next to the photo, so open the
     menu under it with the pointer aimed at the pill. */
  body:has(.navbar-header--lead-board) .kanban-switch-card {
    left: 56px;
    right: auto;
    transform: none;
    animation-name: kanban-switch-in-right;
  }

  body:has(.navbar-header--lead-board) .kanban-switch-card::before {
    left: 30px;
  }

  .kanban-switch-option {
    position: relative;
    width: 100%;
    height: 36px;
    border: none;
    border-radius: 10px;
    background: transparent;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0 10px 0 8px;
    color: #3b3352;
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
    cursor: pointer;
    transition: background-color 150ms ease, color 140ms ease, opacity 100ms ease;
  }

  .kanban-switch-option:hover:not(.is-active) {
    background: #f8f5fc;
  }

  .kanban-switch-option:active {
    opacity: 0.8;
  }

  .kanban-switch-option.is-active {
    background: #f3eefc;
    color: var(--color-primary);
  }

  .kanban-switch-option__icon {
    width: 22px;
    height: 22px;
    border-radius: 7px;
    background: transparent;
    color: #8b84a0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    flex-shrink: 0;
  }

  .kanban-switch-option.is-active .kanban-switch-option__icon {
    background: #fff;
    color: var(--color-primary);
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
  }

  .kanban-switch-option__label {
    flex: 1 1 auto;
    text-align: left;
  }

  .kanban-switch-option__check {
    color: var(--color-primary);
    font-size: 13px;
  }
}

@keyframes kanban-switch-in {
  from {
    opacity: 0;
    transform: translateX(-50%) translateY(-6px) scale(0.98);
  }
  to {
    opacity: 1;
    transform: translateX(-50%) translateY(0) scale(1);
  }
}

@keyframes kanban-switch-in-right {
  from {
    opacity: 0;
    transform: translateY(-6px) scale(0.98);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

@media (min-width: 769px) and (max-width: 1199px) {
  .sidebar-mobile-toggle {
    display: none !important;
  }

  .navbar-header-toolbar {
    grid-template-columns: minmax(240px, max-content) minmax(0, 1fr);
  }

  .navbar-header-left {
    min-width: 240px;
    width: max-content;
    max-width: 100%;
    overflow: hidden;
  }

  .navbar-header-left-row {
    min-width: 0;
    width: 100%;
    max-width: 100%;
    overflow: hidden;
  }

  .module-tabs-nav {
    flex: 0 1 auto;
    width: max-content;
    min-width: 0;
    max-width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
  }

  .module-tab-btn,
  .kanban-tab-btn {
    flex: 0 0 auto;
  }

  .navbar-header-right {
    min-width: 0;
    overflow: hidden;
  }

  .search-area-column {
    flex: 1 1 0;
    min-width: 0;
    max-width: 100%;
    width: auto;
  }

  .search-wrapper,
  .search-wrapper-expanded,
  .search-wrapper-tall {
    min-width: 0 !important;
    width: 100%;
    max-width: 100%;
    overflow: hidden;
  }

  .search-input-container,
  .search-input-container-tall {
    min-width: 0 !important;
  }
}

.top-module-btn:active:not(:disabled):not(.disabled),
.module-tab-btn:active:not(:disabled):not(.disabled),
.kanban-tab-btn:active:not(:disabled):not(.disabled),
.btn-create-new:active:not(:disabled):not(.disabled),
.action-icon-btn:active:not(:disabled):not(.disabled),
.search-icon-btn:active:not(:disabled),
.search-filter-btn:active:not(:disabled),
.search-clear-btn:active:not(:disabled),
.create-property-btn:active:not(:disabled):not(.disabled),
.navbar-create-listing:active:not(:disabled):not(.disabled),
.profile-quick-menu-item:active:not(:disabled),
.profile-avatar-btn:active:not(:disabled),
.profile-contact-btn:active:not(:disabled),
.search-trigger:active,
.announcement-popup__btn:active:not(:disabled) {
  opacity: 0.76;
}

.navbar-header .back-button,
.sidebar-mobile-toggle,
.module-tab-select {
  transition: opacity 100ms ease;
}

.navbar-header .back-button:hover,
.sidebar-mobile-toggle:hover {
  opacity: 0.82;
}

.navbar-header .back-button:active:not(:disabled),
.sidebar-mobile-toggle:active:not(:disabled),
.module-tab-select:active {
  opacity: 0.72;
}

@media (prefers-reduced-motion: reduce) {
  .top-module-btn,
  .module-tab-btn,
  .kanban-tab-btn,
  .btn-create-new,
  .action-icon-btn,
  .search-icon-btn,
  .search-filter-btn,
  .search-clear-btn,
  .create-property-btn,
  .navbar-create-listing,
  .profile-quick-menu-item,
  .profile-avatar-btn,
  .profile-contact-btn,
  .search-trigger,
  .announcement-popup__btn,
  .mob-header-menu,
  .mob-header-back,
  .navbar-header .back-button,
  .sidebar-mobile-toggle,
  .module-tab-select,
  .kanban-mob-title-btn,
  .kanban-mob-title-chev,
  .mob-nav-title-enter-active,
  .mob-nav-title-leave-active,
  .lead-board-add,
  .kanban-switch-option {
    transition: none;
  }

  .mob-nav-title-enter-from,
  .mob-nav-title-leave-to {
    opacity: 1;
    transform: none;
  }

  .navbar-header .back-button:hover,
  .sidebar-mobile-toggle:hover,
  .navbar-header .back-button:active,
  .sidebar-mobile-toggle:active,
  .module-tab-select:active,
  .kanban-mob-title-btn:active,
  .kanban-switch-option:active {
    opacity: 1;
  }

  .lead-board-add:active {
    transform: none;
  }

  .top-module-btn:active:not(:disabled):not(.disabled),
  .module-tab-btn:active:not(:disabled):not(.disabled),
  .kanban-tab-btn:active:not(:disabled):not(.disabled),
  .btn-create-new:active:not(:disabled):not(.disabled),
  .action-icon-btn:active:not(:disabled):not(.disabled),
  .search-icon-btn:active:not(:disabled),
  .search-filter-btn:active:not(:disabled),
  .search-clear-btn:active:not(:disabled),
  .create-property-btn:active:not(:disabled):not(.disabled),
  .navbar-create-listing:active:not(:disabled):not(.disabled),
  .profile-quick-menu-item:active:not(:disabled),
  .profile-avatar-btn:active:not(:disabled),
  .profile-contact-btn:active:not(:disabled),
  .search-trigger:active,
  .announcement-popup__btn:active:not(:disabled) {
    opacity: 1;
  }
}

.top-module-btn:focus-visible,
.module-tab-btn:focus-visible,
.kanban-tab-btn:focus-visible,
.btn-create-new:focus-visible,
.action-icon-btn:focus-visible,
.create-property-btn:focus-visible,
.navbar-create-listing:focus-visible,
.profile-quick-menu-item:focus-visible,
.profile-avatar-btn:focus-visible,
.profile-contact-btn:focus-visible,
.announcement-popup__btn:focus-visible,
.mob-header-back:focus-visible,
.navbar-header .back-button:focus-visible,
.sidebar-mobile-toggle:focus-visible,
.search-icon-btn:focus-visible,
.search-filter-btn:focus-visible,
.search-clear-btn:focus-visible,
.module-tab-select:focus-visible,
.kanban-mob-title-btn:focus-visible,
.lead-board-add:focus-visible,
.lead-board-switch:focus-visible,
.kanban-switch-option:focus-visible {
  outline: 2px solid var(--color-primary);
  outline-offset: 2px;
}

.action-icon-btn:focus-visible {
  outline: 2px solid var(--color-primary) !important;
}

/* Super admin "Duplicates" toggle beside the lead search */
.dup-only-toggle {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  min-height: 32px;
  padding: 0 10px;
  border: 1px solid #e3dcea;
  border-radius: 6px;
  background: #ffffff;
  color: var(--color-primary);
  font-size: .75rem;
  font-weight: 600;
  white-space: nowrap;
  cursor: pointer;
  transition: background 150ms ease, border-color 150ms ease, color 150ms ease;
}

.dup-only-toggle iconify-icon {
  font-size: 15px;
}

.dup-only-toggle:hover {
  border-color: var(--color-primary);
}

.dup-only-toggle.is-active {
  background: var(--gradient-primary);
  border-color: var(--color-primary);
  color: #ffffff;
}

.dup-only-toggle:focus-visible {
  outline: 2px solid var(--color-primary);
  outline-offset: 2px;
}

/* Blacklisted toggle — same shape, the card label's red */
.dup-only-toggle--blacklist {
  color: #b66262;
}

.dup-only-toggle--blacklist:hover {
  border-color: #b66262;
}

.dup-only-toggle--blacklist.is-active {
  background: linear-gradient(135deg, #be6666 0%, #b66262 100%);
  border-color: #b66262;
  color: #ffffff;
}

/* Broker toggle — amber, like the card's Broker badge */
.dup-only-toggle--broker {
  color: #d97706;
}

.dup-only-toggle--broker:hover {
  border-color: #d97706;
}

.dup-only-toggle--broker.is-active {
  background: linear-gradient(135deg, #fbbf24 0%, #d97706 100%);
  border-color: #d97706;
  color: #ffffff;
}

.dup-only-toggle__x {
  font-size: 13px !important;
  opacity: .85;
}

.dup-only-toggle--mobile {
  flex: 0 0 40px;
  width: 40px;
  height: 40px;
  padding: 0;
  justify-content: center;
  border-color: #ece7f2;
  border-radius: 50%;
  box-shadow: 0 4px 12px rgba(115, 62, 135, 0.08);
}

.dup-only-toggle--mobile iconify-icon {
  font-size: 18px;
}

@media (max-width: 768px) {
  .dup-only-toggle:not(.dup-only-toggle--mobile) {
    display: none;
  }
}

</style>

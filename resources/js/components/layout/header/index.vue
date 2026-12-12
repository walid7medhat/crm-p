<template>
  <Teleport to="body" :disabled="!isMobileViewport">
  <aside
    class="sidebar"
    :class="{
      active: isSidebarActive && !isMobileViewport,
      'sidebar--dashboard-home': isDashboardHome,
      'sidebar-open': isMobileMenuOpen,
      'sidebar--mobile-drawer': isMobileViewport,
      'sidebar--compact-nav': isCompactNav && !isMobileViewport,
      'mobile-drawer-flyout-open': isMobileViewport && crmListingsExpanded && showCrmListingsDropdown,
    }"
    @mouseenter="!isMobileViewport && (sidebarHover = true)"
    @mouseleave="!isMobileViewport && (sidebarHover = false)"
  >
    <header v-if="isMobileViewport" class="mobile-drawer-header">
      <div class="mobile-drawer-header__brand">
        <span class="mobile-drawer-header__logo">{{ brandShortName }}</span>
        <span class="mobile-drawer-header__title">Properties</span>
      </div>
      <button
        type="button"
        class="mobile-drawer-header__close"
        aria-label="Close menu"
        @click="handleMobileDrawerClose"
      >
        <iconify-icon icon="lucide:x" />
      </button>
    </header>
    <button
      v-if="!isMobileViewport"
      type="button"
      class="sidebar-edge-toggle"
      :aria-label="isSidebarActive ? 'Open menu' : 'Close menu'"
      @pointerdown.stop
      @click.stop="handleSidebarToggleClick"
    >
      <iconify-icon
        icon="lucide:chevron-left"
        class="sidebar-edge-toggle__icon"
        :class="{ 'is-pointing-open': isSidebarActive }"
      />
    </button>
    <div class="sidebar-surface">
    <div
      v-if="!isMobileViewport"
      class="sidebar-brand"
      :class="{
        'sidebar-brand--collapsed': isSidebarActive,
        'sidebar-brand--opens': isSidebarActive,
        'sidebar-brand--luxvant': isLuxvantBrand,
      }"
      :style="{ '--sidebar-collapsed-logo': `url('${collapsedBrandLogo}')` }"
      :role="isSidebarActive ? 'button' : undefined"
      :tabindex="isSidebarActive ? 0 : undefined"
      :aria-label="isSidebarActive ? 'Open menu' : undefined"
      @click="isSidebarActive && handleSidebarToggleClick()"
      @keydown.enter.prevent="isSidebarActive && handleSidebarToggleClick()"
      @keydown.space.prevent="isSidebarActive && handleSidebarToggleClick()"
    >
      <div class="sidebar-brand__mark">
        <img
          :src="oiaBrandLogo"
          :alt="brandCompanyName"
          class="sidebar-brand__logo"
          :class="{ 'sidebar-brand__logo--luxvant': isLuxvantBrand }"
          width="86"
          height="44"
        />
      </div>
    </div>
    <!-- Menu -->
    <div class="sidebar-menu-area" @click="onMobileSidebarNavClick">
      <ul class="sidebar-menu">
        <li>
          <router-link
            :to="isShowOnlyListing ? '/alllisting' : '/'"
            custom
            v-slot="{ navigate, href }"
          >
            <a
              :href="href"
              class="sidebar-nav-link sidebar-nav-link--dashboard"
              :class="{ active: isSidebarModuleActive('dashboard') }"
              @mouseenter="prefetchRoute(isShowOnlyListing ? '/alllisting' : '/')"
              @click="navigate"
            >
              <img :src="dashboardIcon" class="imgicon" alt="" width="20" height="20" />
              <span>Dashboard</span>
            </a>
          </router-link>
        </li>

        <li
          v-if="showCrmDropdown"
          :class="{
            dropdown: true,
            open: activeDropdown === 'crm',
            'dropdown-open': activeDropdown === 'crm',
            'active-parent': isSidebarModuleActive('crm'),
          }"
        >
          <a  v-if="!isHr" href="javascript:void(0)" @click.stop.prevent="handleCrmClick" :class="{ active: isSidebarModuleActive('crm') }">
            <img :src="crmIcon" class="imgicon" alt="" width="20" height="20" />
            <span>CRM</span>
            <span class="dropdown-arrow dropdown-arrow--crm" :class="{ rotated: activeDropdown === 'crm' }" />
          </a>
          <transition @before-enter="beforeEnter" @enter="enter" @after-enter="afterEnter" @before-leave="beforeLeave" @leave="leave" @after-leave="afterLeave">
          <ul v-if="!isHr" v-show="activeDropdown === 'crm'" class="sidebar-submenu sidebar-submenu--crm">
            <li v-if="canShowLeadsTab" :class="['nav-link', { 'active-page': isSidebarCrmSectionActive(CRM_SECTIONS.LEAD) }]">
              <a href="/kanban" class="sidebar-nav-link sidebar-nav-link--leads" @mouseenter="prefetchRoute('/kanban')" @click.prevent="goToCrmSection(CRM_SECTIONS.LEAD)">
                <img :src="leadsIcon" class="imgicon submenu-icon" alt="" />
                <span>Leads</span>
              </a>
            </li>
            <li v-if="canShowLeadsTab" :class="['nav-link', { 'active-page': isSidebarCrmSectionActive(CRM_SECTIONS.DEAL) }]">
              <a href="/kanban_deal" class="sidebar-nav-link" @mouseenter="prefetchRoute('/kanban_deal')" @click.prevent="goToCrmSection(CRM_SECTIONS.DEAL)">
                <img :src="dealsIcon" class="imgicon submenu-icon" alt="" />
                <span>Deals</span>
              </a>
            </li>
            <li
              v-if="showCrmListingsDropdown"
              :class="{
                dropdown: true,
                'sidebar-submenu__nested': true,
                open: crmListingsExpanded,
                'dropdown-open': crmListingsExpanded,
                'active-parent': isSidebarCrmSectionActive(CRM_SECTIONS.LISTINGS),
              }"
            >
              <a href="javascript:void(0)" @click.stop.prevent="handleCrmListingsClick" :class="{ active: isSidebarCrmSectionActive(CRM_SECTIONS.LISTINGS) }">
                <img :src="listingsIcon" class="imgicon submenu-icon" alt="" />
                <span>Listings</span>
                <span class="dropdown-arrow dropdown-arrow--nested" :class="{ rotated: crmListingsExpanded }" />
              </a>
              <transition @before-enter="beforeEnter" @enter="enter" @after-enter="afterEnter" @before-leave="beforeLeave" @leave="leave" @after-leave="afterLeave">
              <ul v-if="crmListingsExpanded && !isMobileViewport" class="sidebar-submenu sidebar-submenu--grouped sidebar-submenu--nested">
                <template v-for="section in listingsSidebarSections" :key="section.key">
                  <li v-if="section.key !== 'listings'" class="sidebar-submenu__heading sidebar-submenu__heading--with-icon">
                    <img v-if="section.iconSrc" :src="section.iconSrc" class="imgicon submenu-icon" alt="" />
                    <span>{{ section.title }}</span>
                  </li>
                  <li
                    v-for="item in section.items"
                    :key="`${section.key}-${item.path}`"
                    :class="['nav-link', { 'active-page': isSidebarSubItemActive(item.path) }]"
                  >
                    <a
                      href="#"
                      class="sidebar-nav-link"
                      :class="{ 'sidebar-nav-link--under-heading': section.key !== 'listings' }"
                      @mouseenter="prefetchRoute(item.path)"
                      @click.prevent="goToListingsItem(item.path)"
                    >
                      <img
                        v-if="section.key === 'listings' && section.iconSrc"
                        :src="section.iconSrc"
                        class="imgicon submenu-icon"
                        alt=""
                      />
                      <span class="menu-label">{{ item.label }}</span>
                      <span
                        v-if="item.count > 0"
                        :key="item.count"
                        class="menu-count"
                        :class="{ 'menu-count--pop': poppedCountPaths[item.path] === item.count }"
                      >{{ item.count }}</span>
                      <span v-else-if="countsLoading && item.count !== undefined" class="menu-count loading">…</span>
                    </a>
                  </li>
                </template>
              </ul>
              </transition>
            </li>
            <li
              v-else-if="showCrmListingsFlat"
              :class="['nav-link', { 'active-page': isSidebarCrmSectionActive(CRM_SECTIONS.LISTINGS) }]"
            >
              <a href="#" class="sidebar-nav-link" @mouseenter="prefetchRoute(crmListingsFlatPath)" @click.prevent="goToCrmListingsFlat">
                <img :src="listingsIcon" class="imgicon submenu-icon" alt="" />
                <span>Listings</span>
              </a>
            </li>
          </ul>
          </transition>
        </li>

        <!-- Accountant (own item, outside CRM): super_admin, or the view-accountant-page permission. -->
        <li v-if="canSeeAccountantNav">
          <router-link
            to="/accountant"
            class="sidebar-nav-link"
            :class="{ active: route.path === '/accountant' || route.path.startsWith('/accountant/') }"
            @mouseenter="prefetchRoute('/accountant')"
          >
            <img :src="dealsIcon" class="imgicon" alt="" width="20" height="20" />
            <span>Accountant</span>
          </router-link>
        </li>

        <li
          v-if="!isHr && canSeeCalculators"
          :class="{
            dropdown: true,
            open: activeDropdown === 'calculator',
            'dropdown-open': activeDropdown === 'calculator',
            'active-parent': isSidebarModuleActive('calculator'),
          }"
        >
          <a href="javascript:void(0)" @click.stop.prevent="toggleDropdown('calculator')" :class="{ active: isSidebarModuleActive('calculator') }">
            <img :src="calculatorIcon" class="imgicon" alt="" width="20" height="20" />
            <span>Calculators</span>
            <span class="dropdown-arrow" :class="{ rotated: activeDropdown === 'calculator' }" />
          </a>
          <transition @before-enter="beforeEnter" @enter="enter" @after-enter="afterEnter" @before-leave="beforeLeave" @leave="leave" @after-leave="afterLeave">
          <ul v-show="activeDropdown === 'calculator'" class="sidebar-submenu sidebar-submenu--crm sidebar-submenu--calculator">
            <li
              v-for="item in calculatorMenuItems"
              :key="item.path"
              :class="['nav-link', { 'active-page': isSidebarSubItemActive(item.path) }]"
            >
              <router-link :to="item.path" custom v-slot="{ navigate, href }">
                <a
                  :href="href"
                  class="sidebar-nav-link sidebar-nav-link--calculator"
                  :title="item.name"
                  @mouseenter="prefetchRoute(item.path)"
                  @click="navigate"
                >
                  <iconify-icon :icon="item.icon" class="menu-icon submenu-icon" />
                  <span>{{ item.label }}</span>
                </a>
              </router-link>
            </li>
          </ul>
          </transition>
        </li>

        <li v-if="isSuperAdmin || user.id === 186 || isHr">
          <router-link to="/hr" custom v-slot="{ navigate, href }">
            <a
              :href="href"
              class="sidebar-nav-link sidebar-nav-link--hr"
              :class="{ active: isSidebarModuleActive('hr') }"
              @mouseenter="prefetchRoute('/hr')"
              @click="navigate"
            >
              <img :src="hrIcon" class="imgicon" alt="" width="20" height="20" />
              <span>HR</span>
            </a>
          </router-link>
        </li>

        <li v-if="canSeeMarketing">
          <router-link to="/marketing" custom v-slot="{ navigate, href }">
            <a
              :href="href"
              class="sidebar-nav-link"
              :class="{ active: isSidebarModuleActive('marketing') }"
              @mouseenter="prefetchRoute('/marketing')"
              @click="navigate"
            >
              <iconify-icon icon="lucide:clapperboard" class="menu-icon" />
              <span>Marketing</span>
            </a>
          </router-link>
        </li>

        <li v-if="canBookPhotoshoot">
          <router-link to="/photo-shoots" custom v-slot="{ navigate, href }">
            <a
              :href="href"
              class="sidebar-nav-link"
              :class="{ active: isSidebarSubItemActive('/photo-shoots') }"
              @mouseenter="prefetchRoute('/photo-shoots')"
              @click="navigate"
            >
              <iconify-icon icon="lucide:camera" class="menu-icon" />
              <span>Photo Shoots</span>
            </a>
          </router-link>
        </li>

        <li
          v-if="filteredUsersItems.length > 0"
          :class="{ dropdown: true, open: activeDropdown === 'users', 'active-parent': isSidebarModuleActive('agents') }"
        >
          <a href="javascript:void(0)" @click="toggleDropdown('users')" :class="{ active: isSidebarModuleActive('agents') }">
            <img :src="agentsIcon" class="imgicon" alt="" width="20" height="20" />
            <span>Agents</span>
            <span class="dropdown-arrow" :class="{ rotated: activeDropdown === 'users' }" />
          </a>
          <transition @before-enter="beforeEnter" @enter="enter" @after-enter="afterEnter" @before-leave="beforeLeave" @leave="leave" @after-leave="afterLeave">
            <ul v-show="activeDropdown === 'users'" class="sidebar-submenu">
              <li v-for="item in filteredUsersItems" :key="item.path" :class="['nav-link', { 'active-page': isSidebarSubItemActive(item.path) }]">
                <router-link :to="item.path" custom v-slot="{ navigate, href }">
                  <a
                    :href="href"
                    class="sidebar-nav-link"
                    @mouseenter="prefetchRoute(item.path)"
                    @click="navigate"
                  >{{ item.label }}</a>
                </router-link>
              </li>
            </ul>
          </transition>
        </li>

        <li v-if="canControlUserAnimation">
          <router-link to="/animation-control" custom v-slot="{ navigate, href }">
            <a
              :href="href"
              class="sidebar-nav-link"
              :class="{ active: isSidebarSubItemActive('/animation-control') }"
              @mouseenter="prefetchRoute('/animation-control')"
              @click="navigate"
            >
              <iconify-icon icon="lucide:sparkles" class="menu-icon" />
              <span>Animation</span>
            </a>
          </router-link>
        </li>

        <li v-if="isSuperAdmin">
          <a href="#" class="sidebar-nav-link" @click.prevent="openAskAlt()">
            <iconify-icon icon="lucide:sparkles" class="menu-icon" />
            <span>Ask ALT</span>
          </a>
        </li>

        <li v-if="isSuperAdmin">
          <router-link to="/daily-motivation" custom v-slot="{ navigate, href }">
            <a
              :href="href"
              class="sidebar-nav-link"
              :class="{ active: isSidebarSubItemActive('/daily-motivation') }"
              @mouseenter="prefetchRoute('/daily-motivation')"
              @click="navigate"
            >
              <iconify-icon icon="lucide:sunrise" class="menu-icon" />
              <span>Daily Message</span>
            </a>
          </router-link>
        </li>

        <li v-if="isSuperAdmin || Number(user?.id) === 33">
          <router-link to="/system-announcements" custom v-slot="{ navigate, href }">
            <a
              :href="href"
              class="sidebar-nav-link"
              :class="{ active: isSidebarSubItemActive('/system-announcements') }"
              @mouseenter="prefetchRoute('/system-announcements')"
              @click="navigate"
            >
              <iconify-icon icon="lucide:megaphone" class="menu-icon" />
              <span>Announcements</span>
            </a>
          </router-link>
        </li>

        <li v-if="canBrowseAnnouncements">
          <router-link to="/announcements" custom v-slot="{ navigate, href }">
            <a
              :href="href"
              class="sidebar-nav-link"
              title="Announcements"
              :class="{ active: isSidebarSubItemActive('/announcements') }"
              @mouseenter="prefetchRoute('/announcements')"
              @click="navigate"
            >
              <iconify-icon icon="lucide:megaphone" class="menu-icon" />
              <span>Announcements</span>
            </a>
          </router-link>
        </li>

        <li v-if="!isShowOnlyListing">
          <router-link to="/suggestion" custom v-slot="{ navigate, href }">
            <a
              :href="href"
              class="sidebar-nav-link"
              :class="{ active: isSidebarSubItemActive('/suggestion') }"
              @mouseenter="prefetchRoute('/suggestion')"
              @click="navigate"
            >
              <img :src="suggestionIcon" class="imgicon" alt="" width="20" height="20" />
              <span>Suggestions</span>
            </a>
          </router-link>
        </li>

        <li
          v-if="settingsSidebarSections.length > 0"
          class="sidebar-menu__settings"
          :class="{ dropdown: true, open: activeDropdown === 'settings', 'active-parent': isSidebarModuleActive('settings') }"
        >
          <a href="javascript:void(0)" @click="toggleDropdown('settings')" :class="{ active: isSidebarModuleActive('settings') }">
            <img :src="roleIcon" class="imgicon" alt="" width="20" height="20" />
            <span>Settings</span>
            <span class="dropdown-arrow" :class="{ rotated: activeDropdown === 'settings' }" />
          </a>
          <transition @before-enter="beforeEnter" @enter="enter" @after-enter="afterEnter" @before-leave="beforeLeave" @leave="leave" @after-leave="afterLeave">
            <ul v-show="activeDropdown === 'settings'" class="sidebar-submenu sidebar-submenu--grouped">
              <template v-for="section in settingsSidebarSections" :key="section.key">
                <li class="sidebar-submenu__heading">{{ section.title }}</li>
                <li v-for="item in section.items" :key="`${section.key}-${item.path}`" :class="['nav-link', { 'active-page': isSidebarSubItemActive(item.path) }]">
                <router-link :to="item.path" custom v-slot="{ navigate, href }">
                  <a
                    :href="href"
                    class="sidebar-nav-link"
                    @mouseenter="prefetchRoute(item.path)"
                    @click="navigate"
                  >
                    <img v-if="item.iconSrc" :src="item.iconSrc" class="imgicon submenu-icon" alt="" />
                    <iconify-icon v-else-if="item.icon" :icon="item.icon" class="menu-icon submenu-icon" />
                    <span>{{ item.label }}</span>
                  </a>
                </router-link>
              </li>
              </template>
            </ul>
          </transition>
        </li>
      </ul>
    </div>

    <div v-if="!isMobileViewport && user" class="sidebar-user" :class="{ 'sidebar-user--collapsed': isSidebarActive }">
      <img
        v-if="user.avatar"
        :src="user.avatar"
        alt=""
        class="sidebar-user__avatar"
        width="36"
        height="36"
      />
      <span v-else class="sidebar-user__avatar sidebar-user__avatar--fallback">{{ sidebarUserInitial }}</span>
      <span v-show="!isSidebarActive" class="sidebar-user__meta">
        <span class="sidebar-user__label">Logged in</span>
        <span class="sidebar-user__name">{{ user.name }}</span>
      </span>
      <button
        v-if="qrCardEnabled"
        type="button"
        class="sidebar-user__qr"
        title="Scan QR"
        aria-label="Scan QR"
        @click="qrCardOpen = true"
      >
        <iconify-icon icon="lucide:qr-code" />
      </button>
    </div>
    <MyQrCardModal v-if="qrCardEnabled" v-model="qrCardOpen" />
    </div>

    <!-- Mobile: Listings panel slides in front of the main menu -->
    <div
      v-if="isMobileViewport && crmListingsExpanded && showCrmListingsDropdown"
      class="mobile-drawer-flyout"
    >
      <div class="mobile-drawer-flyout__head">
        <button type="button" class="mobile-drawer-flyout__back" @click="crmListingsExpanded = false">
          <iconify-icon icon="lucide:chevron-left" />
          <span>Listings</span>
        </button>
      </div>
      <ul class="mobile-drawer-flyout__list">
        <template v-for="section in listingsSidebarSections" :key="`flyout-${section.key}`">
          <li v-if="section.key !== 'listings'" class="mobile-drawer-flyout__section">{{ section.title }}</li>
          <li
            v-for="item in section.items"
            :key="`flyout-${section.key}-${item.path}`"
            :class="{ 'is-active': isSidebarSubItemActive(item.path) }"
          >
            <a href="#" class="mobile-drawer-flyout__link" @click.prevent="goToListingsItem(item.path)">
              <span>{{ item.label }}</span>
              <span v-if="item.count > 0" class="mobile-drawer-flyout__count">{{ item.count }}</span>
              <span v-else-if="countsLoading && item.count !== undefined" class="mobile-drawer-flyout__count loading">…</span>
            </a>
          </li>
        </template>
      </ul>
    </div>
  </aside>
  </Teleport>

  <Teleport to="body">
    <div
      v-if="isMobileMenuOpen"
      class="mobile-sidebar-overlay"
      aria-hidden="true"
      @click="closeMobileMenu"
    />
  </Teleport>

  <Teleport to="body">
    <nav
      v-if="isCompactNav"
      ref="mobileTabBarRef"
      class="mobile-tab-bar"
      :class="{ 'mobile-tab-bar--no-create': !showCreateAction, 'is-dragging': tabDragging }"
      aria-label="Primary"
    >
      <svg class="mobile-tab-bar__plate" :viewBox="`0 0 ${plateW} ${plateH}`" aria-hidden="true">
        <defs>
          <linearGradient id="tabPlateRim" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="rgba(212, 175, 55, 0.2)" />
            <stop offset="62%" stop-color="rgba(212, 175, 55, 0.45)" />
            <stop offset="100%" stop-color="#d4af37" />
          </linearGradient>
        </defs>
        <path :d="platePath" fill="#ffffff" stroke="url(#tabPlateRim)" stroke-width="1.5" />
      </svg>
      <span
        class="mobile-tab-bar__bead"
        :class="{ 'is-on': tabBeadOn, 'is-dragging': tabDragging }"
        :style="tabBeadStyle"
        role="slider"
        aria-label="Drag to switch menu"
        :aria-valuetext="beadLabel"
        tabindex="0"
        @pointerdown="onBeadPointerDown"
        @pointermove="onBeadPointerMove"
        @pointerup="onBeadPointerUp"
        @pointercancel="onBeadPointerUp"
        @keydown="onBeadKeydown"
      >
        <iconify-icon :icon="beadIcon" color="#733E87" />
        <span class="mobile-tab-bar__bead-label">{{ beadLabel }}</span>
      </span>
      <div class="mobile-tab-bar__group">
        <router-link :to="compactHomePath" custom v-slot="{ href, navigate }">
          <a
            ref="tabHomeRef"
            :href="href"
            class="mobile-tab-bar__item"
            :class="{ 'is-active': isHomeTabActive, 'is-selected': tabBeadOn && shownTabKey === 'home' }"
            @click="onTabHome(navigate, $event)"
          >
            <iconify-icon icon="lucide:layout-grid" class="mobile-tab-bar__icon" />
            <span>Home</span>
          </a>
        </router-link>
        <router-link v-if="showTabLeads" to="/kanban" custom v-slot="{ href, navigate }">
          <a
            ref="tabLeadsRef"
            :href="href"
            class="mobile-tab-bar__item"
            :class="{ 'is-active': isCoreDockLeadsActive && !isMobileMenuOpen, 'is-selected': tabBeadOn && shownTabKey === 'leads' }"
            @click="onTabLeads(navigate, $event)"
          >
            <iconify-icon icon="lucide:inbox" class="mobile-tab-bar__icon" />
            <span>Leads</span>
          </a>
        </router-link>
      </div>
      <button
        v-if="showCreateAction"
        type="button"
        class="mobile-tab-bar__create"
        :class="{ 'is-open': showCreateSheet }"
        :aria-expanded="showCreateSheet ? 'true' : 'false'"
        aria-label="Create"
        @click="toggleCreateSheet"
      >
        <iconify-icon :icon="showCreateSheet ? 'lucide:x' : 'lucide:plus'" />
        <span class="mobile-tab-bar__create-label">Create</span>
      </button>
      <div class="mobile-tab-bar__group">
        <router-link v-if="showTabListings" :to="crmListingsFlatPath" custom v-slot="{ href, navigate }">
          <a
            ref="tabListingsRef"
            :href="href"
            class="mobile-tab-bar__item"
            :class="{ 'is-active': isListingsTabActive && !isMobileMenuOpen, 'is-selected': tabBeadOn && shownTabKey === 'listings' }"
            @click="onTabListings(navigate, $event)"
          >
            <iconify-icon icon="lucide:building-2" class="mobile-tab-bar__icon" />
            <span>Listings</span>
          </a>
        </router-link>
        <button
          ref="tabMoreRef"
          type="button"
          class="mobile-tab-bar__item"
          :class="{
            'is-active': isMobileViewport ? showMoreSheet : isMobileMenuOpen,
            'is-selected': tabBeadOn && shownTabKey === 'more',
          }"
          :aria-expanded="(isMobileViewport ? showMoreSheet : isMobileMenuOpen) ? 'true' : 'false'"
          @click="onTabMore"
        >
          <iconify-icon icon="lucide:sparkles" class="mobile-tab-bar__icon" />
          <span>More</span>
        </button>
      </div>
    </nav>
  </Teleport>

  <Teleport to="body">
    <div
      v-if="isCompactNav && showCreateSheet"
      class="mobile-create-sheet"
      @click.self="closeCreateSheet"
    >
      <div class="mobile-create-sheet__panel" role="dialog" aria-modal="true" aria-label="Create">
        <div class="mobile-create-sheet__choices">
          <button
            v-if="canCreateLead"
            type="button"
            class="mobile-create-card"
            @click="onCreateLead"
          >
            <span class="mobile-create-card__icon mobile-create-card__icon--lead">
              <iconify-icon icon="lucide:user-round-plus" />
            </span>
            <span class="mobile-create-card__copy">
              <span class="mobile-create-card__label">Create Lead</span>
              <span class="mobile-create-card__hint">Add a new lead to the board</span>
            </span>
            <iconify-icon icon="lucide:chevron-right" class="mobile-create-card__chevron" />
          </button>
          <button
            v-if="canCreateListing"
            type="button"
            class="mobile-create-card"
            @click="onCreateListing"
          >
            <span class="mobile-create-card__icon mobile-create-card__icon--listing">
              <iconify-icon icon="lucide:building-2" />
            </span>
            <span class="mobile-create-card__copy">
              <span class="mobile-create-card__label">New Listing</span>
              <span class="mobile-create-card__hint">Publish a property listing</span>
            </span>
            <iconify-icon icon="lucide:chevron-right" class="mobile-create-card__chevron" />
          </button>
        </div>
      </div>
    </div>
  </Teleport>

  <Teleport to="body">
    <div
      v-if="isMobileViewport && showMoreSheet"
      class="mobile-more-sheet"
      @click.self="closeMoreSheet"
    >
      <div class="mobile-more-sheet__panel" role="dialog" aria-modal="true" aria-label="More" @click.stop>
        <header class="mobile-more-sheet__top">
          <p class="mobile-more-sheet__title">More</p>
          <button type="button" class="mobile-more-sheet__x" aria-label="Close" @click.stop="closeMoreSheet">
            <iconify-icon icon="lucide:x" />
          </button>
        </header>

        <div ref="moreSheetScrollRef" class="mobile-more-sheet__scroll">
          <div class="mobile-more-grid">
            <button type="button" class="mobile-more-tile" :class="{ 'is-active': isHomeTabActive }" @click.stop="onMoreHome">
              <span class="mobile-more-tile__icon"><img :src="dashboardIcon" alt="" /></span>
              <span class="mobile-more-tile__label">Dashboard</span>
              <span class="mobile-more-tile__hint">Home overview</span>
            </button>

            <button
              v-if="canShowLeadsTab"
              type="button"
              class="mobile-more-tile"
              :class="{ 'is-active': isSidebarCrmSectionActive(CRM_SECTIONS.LEAD) }"
              @click.stop="onMoreLead"
            >
              <span class="mobile-more-tile__icon"><img :src="leadsIcon" alt="" /></span>
              <span class="mobile-more-tile__label">Leads</span>
              <span class="mobile-more-tile__hint">Pipeline & board</span>
            </button>

            <button
              v-if="canShowLeadsTab"
              type="button"
              class="mobile-more-tile"
              :class="{ 'is-active': isSidebarCrmSectionActive(CRM_SECTIONS.DEAL) }"
              @click.stop="onMoreDeal"
            >
              <span class="mobile-more-tile__icon"><img :src="dealsIcon" alt="" /></span>
              <span class="mobile-more-tile__label">Deals</span>
              <span class="mobile-more-tile__hint">Conversions & deals</span>
            </button>

            <button
              v-if="showCrmListingsDropdown"
              type="button"
              class="mobile-more-tile mobile-more-tile--branch"
              :class="{ 'is-active': moreOpenGroup === 'listings' || isSidebarCrmSectionActive(CRM_SECTIONS.LISTINGS) }"
              :aria-expanded="moreOpenGroup === 'listings' ? 'true' : 'false'"
              @click.stop="toggleMoreGroup('listings')"
            >
              <span class="mobile-more-tile__icon"><img :src="listingsIcon" alt="" /></span>
              <span class="mobile-more-tile__label">Listings</span>
              <span class="mobile-more-tile__hint">Inventory & portals</span>
              <span class="mobile-more-tile__badge" aria-hidden="true">
                <iconify-icon :icon="moreOpenGroup === 'listings' ? 'lucide:chevron-down' : 'lucide:chevron-right'" />
              </span>
            </button>
            <div v-if="moreOpenGroup === 'listings' && showCrmListingsDropdown" class="mobile-more-subpanel">
              <p class="mobile-more-subpanel__title">Listings</p>
              <template v-for="section in listingsSidebarSections" :key="`more-${section.key}`">
                <p v-if="section.key !== 'listings'" class="mobile-more-nested__heading">{{ section.title }}</p>
                <button
                  v-for="item in section.items"
                  :key="`more-${section.key}-${item.path}`"
                  type="button"
                  class="mobile-more-subitem"
                  :class="{ 'is-active': isSidebarSubItemActive(item.path) }"
                  @click.stop="onMoreListingItem(item.path)"
                >
                  <span class="mobile-more-subitem__label">{{ item.label }}</span>
                  <span v-if="item.count > 0" class="mobile-more-row__count">{{ item.count }}</span>
                  <iconify-icon icon="lucide:chevron-right" class="mobile-more-subitem__go" />
                </button>
              </template>
            </div>
            <button
              v-if="showCrmListingsFlat"
              type="button"
              class="mobile-more-tile"
              :class="{ 'is-active': isSidebarCrmSectionActive(CRM_SECTIONS.LISTINGS) }"
              @click.stop="onMoreListingsFlat"
            >
              <span class="mobile-more-tile__icon"><img :src="listingsIcon" alt="" /></span>
              <span class="mobile-more-tile__label">Listings</span>
              <span class="mobile-more-tile__hint">Inventory & portals</span>
            </button>

            <button
              v-if="canSeeCalculators"
              type="button"
              class="mobile-more-tile mobile-more-tile--branch"
              :class="{ 'is-active': moreOpenGroup === 'calculators' || isSidebarModuleActive('calculator') }"
              :aria-expanded="moreOpenGroup === 'calculators' ? 'true' : 'false'"
              @click.stop="toggleMoreGroup('calculators')"
            >
              <span class="mobile-more-tile__icon"><img :src="calculatorIcon" alt="" /></span>
              <span class="mobile-more-tile__label">Calculators</span>
              <span class="mobile-more-tile__hint">Payment & fees</span>
              <span class="mobile-more-tile__badge" aria-hidden="true">
                <iconify-icon :icon="moreOpenGroup === 'calculators' ? 'lucide:chevron-down' : 'lucide:chevron-right'" />
              </span>
            </button>
            <div v-if="moreOpenGroup === 'calculators'" class="mobile-more-subpanel">
              <p class="mobile-more-subpanel__title">Calculators</p>
              <button
                v-for="item in calculatorMenuItems"
                :key="item.path"
                type="button"
                class="mobile-more-subitem"
                :class="{ 'is-active': isSidebarSubItemActive(item.path) }"
                @click.stop="onMoreGo(item.path)"
              >
                <span class="mobile-more-subitem__label">{{ item.label }}</span>
                <span v-if="item.name" class="mobile-more-subitem__hint">{{ item.name }}</span>
                <iconify-icon icon="lucide:chevron-right" class="mobile-more-subitem__go" />
              </button>
            </div>

            <button
              v-if="isSuperAdmin || user?.id === 186 || isHr"
              type="button"
              class="mobile-more-tile"
              :class="{ 'is-active': isSidebarModuleActive('hr') }"
              @click.stop="onMoreGo('/hr')"
            >
              <span class="mobile-more-tile__icon"><img :src="hrIcon" alt="" /></span>
              <span class="mobile-more-tile__label">HR</span>
              <span class="mobile-more-tile__hint">People & attendance</span>
            </button>

            <button
              v-if="canSeeMarketing"
              type="button"
              class="mobile-more-tile"
              :class="{ 'is-active': isSidebarModuleActive('marketing') }"
              @click.stop="onMoreGo('/marketing')"
            >
              <span class="mobile-more-tile__icon"><iconify-icon icon="lucide:clapperboard" /></span>
              <span class="mobile-more-tile__label">Marketing</span>
              <span class="mobile-more-tile__hint">Campaigns & content</span>
            </button>

            <button
              v-if="canBookPhotoshoot"
              type="button"
              class="mobile-more-tile"
              :class="{ 'is-active': isSidebarSubItemActive('/photo-shoots') }"
              @click.stop="onMoreGo('/photo-shoots')"
            >
              <span class="mobile-more-tile__icon"><iconify-icon icon="lucide:camera" /></span>
              <span class="mobile-more-tile__label">Photo Shoots</span>
              <span class="mobile-more-tile__hint">Bookings & media</span>
            </button>

            <button
              v-if="filteredUsersItems.length"
              type="button"
              class="mobile-more-tile mobile-more-tile--branch"
              :class="{ 'is-active': moreOpenGroup === 'agents' || isSidebarModuleActive('agents') }"
              :aria-expanded="moreOpenGroup === 'agents' ? 'true' : 'false'"
              @click.stop="toggleMoreGroup('agents')"
            >
              <span class="mobile-more-tile__icon"><img :src="agentsIcon" alt="" /></span>
              <span class="mobile-more-tile__label">Agents</span>
              <span class="mobile-more-tile__hint">Team & access</span>
              <span class="mobile-more-tile__badge" aria-hidden="true">
                <iconify-icon :icon="moreOpenGroup === 'agents' ? 'lucide:chevron-down' : 'lucide:chevron-right'" />
              </span>
            </button>
            <div v-if="moreOpenGroup === 'agents'" class="mobile-more-subpanel">
              <p class="mobile-more-subpanel__title">Agents</p>
              <button
                v-for="item in filteredUsersItems"
                :key="item.path"
                type="button"
                class="mobile-more-subitem"
                :class="{ 'is-active': isSidebarSubItemActive(item.path) }"
                @click.stop="onMoreGo(item.path)"
              >
                <span class="mobile-more-subitem__label">{{ item.label }}</span>
                <iconify-icon icon="lucide:chevron-right" class="mobile-more-subitem__go" />
              </button>
            </div>

            <button
              v-if="canControlUserAnimation"
              type="button"
              class="mobile-more-tile"
              :class="{ 'is-active': isSidebarSubItemActive('/animation-control') }"
              @click.stop="onMoreGo('/animation-control')"
            >
              <span class="mobile-more-tile__icon"><iconify-icon icon="lucide:sparkles" /></span>
              <span class="mobile-more-tile__label">Animation</span>
              <span class="mobile-more-tile__hint">Motion controls</span>
            </button>

            <button
              v-if="isSuperAdmin"
              type="button"
              class="mobile-more-tile"
              :class="{ 'is-active': isSidebarSubItemActive('/daily-motivation') }"
              @click.stop="onMoreGo('/daily-motivation')"
            >
              <span class="mobile-more-tile__icon"><iconify-icon icon="lucide:sunrise" /></span>
              <span class="mobile-more-tile__label">Daily Message</span>
              <span class="mobile-more-tile__hint">Morning notes</span>
            </button>

            <button
              v-if="isSuperAdmin"
              type="button"
              class="mobile-more-tile"
              :class="{ 'is-active': isSidebarSubItemActive('/system-announcements') }"
              @click.stop="onMoreGo('/system-announcements')"
            >
              <span class="mobile-more-tile__icon"><iconify-icon icon="lucide:megaphone" /></span>
              <span class="mobile-more-tile__label">Announcements</span>
              <span class="mobile-more-tile__hint">System broadcasts</span>
            </button>

            <button
              v-if="canBrowseAnnouncements"
              type="button"
              class="mobile-more-tile"
              :class="{ 'is-active': isSidebarSubItemActive('/announcements') }"
              @click.stop="onMoreGo('/announcements')"
            >
              <span class="mobile-more-tile__icon"><iconify-icon icon="lucide:megaphone" /></span>
              <span class="mobile-more-tile__label">Announcements</span>
              <span class="mobile-more-tile__hint">Company updates</span>
            </button>

            <button
              v-if="!isShowOnlyListing"
              type="button"
              class="mobile-more-tile"
              :class="{ 'is-active': isSidebarSubItemActive('/suggestion') }"
              @click.stop="onMoreGo('/suggestion')"
            >
              <span class="mobile-more-tile__icon"><img :src="suggestionIcon" alt="" /></span>
              <span class="mobile-more-tile__label">Suggestions</span>
              <span class="mobile-more-tile__hint">Ideas & feedback</span>
            </button>

            <button
              v-if="settingsSidebarSections.length"
              type="button"
              class="mobile-more-tile mobile-more-tile--branch"
              :class="{ 'is-active': moreOpenGroup === 'settings' || isSidebarModuleActive('settings') }"
              :aria-expanded="moreOpenGroup === 'settings' ? 'true' : 'false'"
              @click.stop="toggleMoreGroup('settings')"
            >
              <span class="mobile-more-tile__icon"><img :src="roleIcon" alt="" /></span>
              <span class="mobile-more-tile__label">Settings</span>
              <span class="mobile-more-tile__hint">Roles & config</span>
              <span class="mobile-more-tile__badge" aria-hidden="true">
                <iconify-icon :icon="moreOpenGroup === 'settings' ? 'lucide:chevron-down' : 'lucide:chevron-right'" />
              </span>
            </button>
            <div v-if="moreOpenGroup === 'settings'" ref="moreSettingsGroupRef" class="mobile-more-subpanel">
              <p class="mobile-more-subpanel__title">Settings</p>
              <template v-for="section in settingsSidebarSections" :key="`more-set-${section.key}`">
                <p class="mobile-more-nested__heading">{{ section.title }}</p>
                <button
                  v-for="item in section.items"
                  :key="`more-set-${section.key}-${item.path}`"
                  type="button"
                  class="mobile-more-subitem"
                  :class="{ 'is-active': isSidebarSubItemActive(item.path) }"
                  @click.stop="onMoreGo(item.path)"
                >
                  <span class="mobile-more-subitem__label">{{ item.label }}</span>
                  <iconify-icon icon="lucide:chevron-right" class="mobile-more-subitem__go" />
                </button>
              </template>
            </div>
          </div>
        </div>

        <div class="mobile-more-sheet__footer">
          <button type="button" class="mobile-more-logout" @click.stop="logoutFromMore">
            <iconify-icon icon="lucide:log-out" />
            <span>Log out</span>
          </button>
        </div>
      </div>
    </div>
  </Teleport>

  <Teleport to="body">
    <nav v-if="false" ref="mobileDockRef" class="mobile-sidebar-dock mobile-sidebar-dock--bayut" aria-label="Mobile menu">
      <span
        class="mobile-sidebar-dock__cursor"
        :class="{ 'mobile-sidebar-dock__cursor--ready': dockCursorReady }"
        :style="dockCursorStyle"
        aria-hidden="true"
      />
      <template v-for="(item, index) in mobileDockItems" :key="item.key || item.path">
        <button
          v-if="item.children || item.sections"
          type="button"
          :ref="(el) => setDockItemRef(el, index)"
          class="mobile-sidebar-dock__item mobile-sidebar-dock__btn"
          :class="{ 'is-active': isDockItemHighlighted(item, index), 'is-chat': item.path === '/admin/chat' }"
          :aria-label="item.label"
          :aria-current="isDockItemHighlighted(item, index) ? 'page' : undefined"
          @click="onDockButtonClick(item, index)"
        >
          <img v-if="item.iconSrc" :src="item.iconSrc" class="mobile-sidebar-dock__icon mobile-sidebar-dock__icon--img" alt="" />
          <iconify-icon v-else :icon="item.icon" class="mobile-sidebar-dock__icon" />
          <span class="mobile-sidebar-dock__label">{{ item.label }}</span>
        </button>
        <router-link
          v-else
          :to="item.path"
          :ref="(el) => setDockItemRef(el, index)"
          class="mobile-sidebar-dock__item"
          :class="{ 'is-active': isDockItemHighlighted(item, index), 'is-chat': item.path === '/admin/chat' }"
          :aria-label="item.label"
          :aria-current="isDockItemHighlighted(item, index) ? 'page' : undefined"
          @click="onDockLinkClick(index)"
        >
          <img v-if="item.iconSrc" :src="item.iconSrc" class="mobile-sidebar-dock__icon mobile-sidebar-dock__icon--img" alt="" />
          <iconify-icon v-else :icon="item.icon" class="mobile-sidebar-dock__icon" />
          <span class="mobile-sidebar-dock__label">{{ item.label }}</span>
        </router-link>
      </template>
    </nav>
  </Teleport>

  <Teleport to="body">
    <div
      v-if="showMobileDockSheet && activeMobileDockGroup"
      class="mobile-dock-sheet-overlay"
      @click.self="closeMobileDockGroup"
    >
      <div class="mobile-dock-sheet">
        <div class="mobile-dock-sheet__head">
          <button type="button" class="mobile-dock-sheet__close" @click="closeMobileDockGroup" aria-label="Close">
            <iconify-icon icon="lucide:x" />
          </button>
        </div>
        <div class="mobile-dock-sheet__list" :class="{ 'mobile-dock-sheet__list--inline-two': !activeMobileDockGroup?.sections?.length && (activeMobileDockGroup?.children?.length || 0) === 2 }">
          <router-link
            v-for="child in activeMobileDockGroup?.children || []"
            :key="`dock-flat-${child.path}`"
            :to="child.path"
            class="mobile-dock-sheet__item"
            :class="{ 'is-active': isDockActive(child.path) }"
            @click="closeMobileDockGroup"
          >
            <img v-if="child.iconSrc" :src="child.iconSrc" class="mobile-dock-sheet__item-icon mobile-dock-sheet__item-icon--img" alt="" />
            <iconify-icon v-else-if="child.icon" :icon="child.icon" class="mobile-dock-sheet__item-icon" />
            <span>{{ child.label }}</span>
            <span v-if="child.count > 0" class="mobile-dock-sheet__count">{{ child.count }}</span>
          </router-link>
          <template v-if="activeMobileDockGroup?.sections?.length">
            <div
              v-for="section in activeMobileDockGroup.sections"
              :key="section.key"
              class="mobile-dock-accordion"
            >
              <button
                type="button"
                class="mobile-dock-accordion__trigger"
                :aria-expanded="mobileDockExpandedSection === section.key"
                @click="toggleMobileDockSection(section.key)"
              >
                <img v-if="section.iconSrc" :src="section.iconSrc" class="mobile-dock-accordion__icon" alt="" />
                <span>{{ section.title }}</span>
                <iconify-icon
                  icon="lucide:chevron-down"
                  class="mobile-dock-accordion__chevron"
                  :class="{ 'is-open': mobileDockExpandedSection === section.key }"
                />
              </button>
              <div
                v-show="mobileDockExpandedSection === section.key"
                class="mobile-dock-accordion__panel"
              >
                <template v-if="section.subsections?.length">
                  <template v-for="sub in section.subsections" :key="sub.key">
                    <div class="mobile-dock-sheet__heading">{{ sub.title }}</div>
                    <router-link
                      v-for="child in sub.items"
                      :key="`${sub.key}-${child.path}`"
                      :to="child.path"
                      class="mobile-dock-sheet__item"
                      :class="{ 'is-active': isDockActive(child.path) }"
                      @click="closeMobileDockGroup"
                    >
                      <span>{{ child.label }}</span>
                      <span v-if="child.count > 0" class="mobile-dock-sheet__count">{{ child.count }}</span>
                    </router-link>
                  </template>
                </template>
                <template v-else>
                  <router-link
                    v-for="child in section.items"
                    :key="child.path"
                    :to="child.path"
                    class="mobile-dock-sheet__item"
                    :class="{ 'is-active': isDockActive(child.path) }"
                    @click="closeMobileDockGroup"
                  >
                    <span>{{ child.label }}</span>
                    <span v-if="child.count > 0" class="mobile-dock-sheet__count">{{ child.count }}</span>
                  </router-link>
                </template>
              </div>
            </div>
          </template>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, getCurrentInstance, watch, nextTick } from 'vue';
import { useSidebarCounts } from '@/composables/useSidebarCounts.js';
import { useRoute, useRouter } from 'vue-router';
import api, { clearAuthToken } from '@/plugins/axios';
import { useSidebar, resetSidebarLayout } from '@/composables/useSidebar.js';
import { useMobileNavigation } from '@/composables/useMobileNavigation.js';
import {
  buildListingsSidebarSections,
  buildSettingsSidebarSections,
  CRM_SECTIONS,
  resolveCrmSection,
} from '@/composables/useLayoutNavigation.js';
import { useLayoutActiveState } from '@/composables/useLayoutActiveState.js';
import { useRoutePrefetch } from '@/composables/useRoutePrefetch.js';
import { startNavProgress } from '@/composables/useNavProgress.js';
import { useBrand } from '@/composables/useBrand.js';
import { openAskAlt } from '@/composables/useAskAlt.js';
import MyQrCardModal from '@/components/qr-card/MyQrCardModal.vue';
import { useQrCardStatus } from '@/composables/useQrCardStatus.js';
import { canSeeAccountant } from '@/utils/accountantAccess.js';

const {
  isLuxvant: isLuxvantBrand,
  companyName: brandCompanyName,
  companyNameShort: brandShortName,
  logos: brandLogos,
} = useBrand();

const logo = ref(brandLogos.on_dark || '/assets/images/LogoWhite.png');
const oiaBrandLogo = ref(brandLogos.primary || '/assets/images/auth/oia-properties-logo.svg');
const collapsedBrandLogo = brandLogos.collapsed || brandLogos.primary || '/assets/images/auth/oia-properties-logo.svg';
const dashboardIcon = ref('/assets/icons/dashboard-icon.svg?v=2');
const leadsIcon = ref('/assets/icons/leads-icon.svg?v=2');
const dealsIcon = ref('/assets/icons/deals-icon.svg?v=2');
const listingsIcon = ref('/assets/icons/listings-icon.svg?v=2');
const requestsIcon = ref('/assets/icons/request-icon.svg?v=2');
const isMobileOpen = ref(false);
const crmIcon = ref('/assets/icons/kanban-icon.svg?v=2');
const ownersIcon = ref('/assets/icons/owners-icon.svg?v=2');
const propertyIcon = ref('/assets/icons/property-icon.svg?v=2');
const unitViewIcon = ref('/assets/icons/unit-view-icon.svg?v=2');
const layoutTypeIcon = ref('/assets/icons/layout-icon.svg?v=2');
const locationIcon = ref('/assets/icons/area-icon.svg?v=2');
const agentsIcon = ref('/assets/icons/agents-icon.svg?v=2');
const roleIcon = ref('/assets/icons/role-icon.svg?v=2');
const hrIcon = ref('/assets/icons/hr-icon.svg?v=2');
const calculatorIcon = ref('/assets/icons/insights-icon.svg?v=2');
const projectsIcon = ref('/assets/icons/projects-icon.svg?v=2');
const featuresIcon = ref('/assets/icons/features-icon.svg?v=2');
const developerIcon = ref('/assets/icons/developer-icon.svg?v=2');
const allChatsIcon = ref('/assets/icons/all-chats-icon.svg?v=2');
const suggestionIcon = ref('/assets/icons/suggestion-icon.svg?v=2');
const insightsIcon = ref('/assets/icons/insights-icon.svg?v=2');

const route = useRoute();
const canSeeAccountantNav = computed(() => canSeeAccountant(user.value));
const router = useRouter();
const { prefetchRoute, prefetchRoutes } = useRoutePrefetch(router);
const activeDropdown = ref(null);
const {
  counts: sidebarCounts,
  loading: countsLoading,
  fetchCounts,
  startPolling,
  stopPolling,
} = useSidebarCounts();
const { proxy } = getCurrentInstance();
const { isSidebarActive, toggleSidebarDesktop, expandSidebarDesktop } = useSidebar();
const {
  isMobileViewport,
  isCompactNav,
  isMobileMenuOpen,
  closeMobileMenu,
  toggleMobileMenu,
  syncMobileViewport,
} = useMobileNavigation();

const sidebarHeaderHover = ref(false);
const sidebarHover = ref(false);

const handleSidebarToggleClick = () => {
  toggleSidebarDesktop();
};

const closeSidebar = () => {
  if (isMobileViewport.value) {
    closeMobileMenu();
    return;
  }
  isMobileOpen.value = false;
  document.body.classList.remove('overlay-active');
  document.querySelector('aside.sidebar')?.classList.remove('sidebar-open');
};

const getUserFromStorage = () => {
  try {
    const userData = localStorage.getItem('user')
    return userData ? JSON.parse(userData) : null
  } catch (error) {
    console.error('Error getting user from storage:', error)
    return null
  }
}

const user = ref(getUserFromStorage());
const qrCardOpen = ref(false);
const { qrCardEnabled } = useQrCardStatus();
const sidebarUserInitial = computed(() => {
  const name = String(user.value?.name || '').trim();
  const parts = name.split(/\s+/).filter(Boolean);
  if (!parts.length) return 'U';
  return parts.slice(0, 2).map((part) => part[0]).join('').toUpperCase();
});

const isAdmin = computed(() => {
  if (!user.value) return false;
  
  const isAdminUser = user.value.roles?.includes('super_admin') || 
                     user.value.roles?.includes('admin') ||
                     proxy.$hasPermission('admin');
  
  return isAdminUser;
});

const canShowLeadsTab = computed(() => {
  if (!user.value) return false;
  return isAdmin.value || proxy.$hasPermission('show-leads');
});

const isShowOnlyListing = computed(() => {
  if (!user.value) return false;
  
  const isAdminUser = user.value.roles?.includes('only show listings');
  
  return isAdminUser;
});

const isCustomAdmin = computed(() => {
  if (!user.value) return false;
   const userId = Number(user.value.id);
  const isAdminUser = user.value.roles?.includes('super_admin') || 
                     (user.value.roles?.includes('admin') && ( userId==30 || userId==33));
  
  return isAdminUser;
});

const isSuperAdmin = computed(() => {
  return user.value?.roles?.includes('super_admin') ?? false;
});
const isHr =computed(() => {
  return user.value?.roles?.includes('hr') ?? false;
});
const isBranchAdmin = computed(() => {
  return user.value?.roles?.includes('branch_admin') ?? false;
});
// Marketing workspace: anyone holding the `marketing` permission — admins included
// (the admin role alone isn't enough). Super admins always see it.
const canSeeMarketing = computed(() => {
  if (!user.value) return false;
  return isSuperAdmin.value || proxy.$hasPermission('marketing');
});
const canControlUserAnimation = computed(() => {
  if (!user.value) return false;
  return isSuperAdmin.value || proxy.$hasPermission('user-animation-control');
});
// Photo Shoots: request a photoshoot — `photo-booking` permission (super admins always).
const canBookPhotoshoot = computed(() => {
  if (!user.value) return false;
  return isSuperAdmin.value || proxy.$hasPermission('photo-booking');
});

const canManageAnnouncements = computed(() => {
  return isSuperAdmin.value || Number(user.value?.id) === 33;
});

const canBrowseAnnouncements = computed(() => {
  if (!user.value || canManageAnnouncements.value || isShowOnlyListing.value) return false;
  return true;
});
const tableItems = computed(() => {
  const c = sidebarCounts.value;
  const items = [
    { path: '/alllisting', label: 'All Listing', colorClass: 'text-warning-main w-auto', count: c?.listings?.all || 0,permission: 'listings-list' },
    { path: '/saved-listings', label: 'Saved', colorClass: 'text-warning-main w-auto', count: 0, permission: 'listings-list' },
    { path: '/property-form', label: 'Create Listing', colorClass: 'text-info-main w-auto', permission: 'listings-create', count: 0 },
    { path: '/notify-me', label: 'Notify me', colorClass: 'text-info-main w-auto', count: 0 ,permission: 'listings-list'},
  ]

  // Luxvant admins add listings themselves, so they get My Listing too (not super_admin).
  const luxvantAdminLister = isLuxvantBrand && !isSuperAdmin.value;
  if ((!isAdmin.value && !isBranchAdmin.value) || luxvantAdminLister) {
    items.splice(1, 0, {
      path: '/my-listing',
      label: 'My Listing',
      colorClass: 'text-warning-main w-auto',
      permission: 'listings-list',
      count: c?.listings?.my || 0
    })
  }

  return items
})

const requestsItems = computed(() => {
  const c = sidebarCounts.value;
  if (isAdmin.value ) {
    const adminItems = [
      { path: '/all-requests', label: 'All Requests', colorClass: 'text-white w-auto', count: c?.orders?.all || 0 },
            { path: '/my-viewings', label: 'Viewings', colorClass: 'text-white w-auto', count: 0, permission: 'listings-list' },

    ]
    // Luxvant admins approve Luxvant listings (UserResource is_dubai_listing_approver).
    if (user.value?.is_dubai_listing_approver) {
      adminItems.push({ path: '/need-approve-requests', label: 'Need Approval Listings', colorClass: 'text-white w-auto', count: c?.needapprove?.all || 0 });
    }
    return adminItems
  } else if ( isBranchAdmin.value) {
    // Only the Dubai branch admin approves listings (Dubai ones).
    return user.value?.is_dubai_listing_approver
      ? [{ path: '/need-approve-requests', label: 'Need Approval Listings', colorClass: 'text-white w-auto', count: c?.needapprove?.all || 0 }]
      : [];
  } else {
    const items = [
      { path: '/my-requests', label: 'Inbound Request', colorClass: 'text-white w-auto', count: c?.requests?.all || 0 ,permission: 'listings-list'},
      { path: '/my-orders', label: 'Outbound Request', colorClass: 'text-white w-auto', count: c?.orders?.all || 0,permission: 'listings-list' },
      { path: '/my-viewings', label: 'Viewings', colorClass: 'text-white w-auto', count: 0, permission: 'listings-list' },
    ];
    
    // Only show hot deal requests for listing team members
    if (user.value?.is_listing_team &&  (user.value.roles?.includes('super_admin') ||  user.value.roles?.includes('admin') ||  user.value.roles?.includes('team_lead') ||  user.value.roles?.includes('manager'))) {
      items.push({ path: '/hotDeal-requests', label: 'Hot Deal Requests', colorClass: 'text-white w-auto', count: c?.hot_deals?.all || 0 });
    }
    
    // branch_admin approves Dubai listings (the API only returns the ones they may approve).
    if (user.value?.roles?.includes('branch_admin') || (user.value?.is_listing_team &&  (user.value.roles?.includes('super_admin') || user.value.roles?.includes('team_lead') ||  user.value.roles?.includes('manager')))) {
      items.push({ path: '/need-approve-requests', label: 'Need Approval Listings', colorClass: 'text-white w-auto', count: c?.needapprove?.all || 0 });
    }
    
    return items;
  }
});

// Computed properties
const filteredTableItems = computed(() => {
  return tableItems.value.filter(item => {
    if (!item.permission) return true;
    return proxy.$hasPermission(item.permission); 
  });
});

const filteredRequestsItems = computed(() => {
  return requestsItems.value.filter(item => {
    if (!item.permission) return true;
    return proxy.$hasPermission(item.permission); 
  });
});

const roleItems = [
  { path: '/roles', label: 'Role & Access', colorClass: 'text-white w-auto', permission: 'roles-list' },
  { path: '/add-role', label: 'Add Role', colorClass: 'text-warning-main w-auto', permission: 'roles-create' },
]

const developersItems = [
  { path: '/developers', label: 'Developers List', colorClass: 'text-white w-auto', permission: 'developers-list' },
  { path: '/add-developer', label: 'Add Developer', colorClass: 'text-white w-auto', permission: 'developers-create' },
]

const ownersItems = [
  { path: '/owners', label: 'Owners List', colorClass: 'text-white w-auto', permission: 'owners-list' },
  { path: '/add-owner', label: 'Add Owner', colorClass: 'text-white w-auto', permission: 'owners-create' },
]

const propertyTypesItems = [
  { path: '/property_types', label: 'Property Types List', colorClass: 'text-white w-auto', permission: 'property_types-list' },
  { path: '/add-property_type', label: 'Add Property Type', colorClass: 'text-white w-auto', permission: 'property_types-create' },
]
const featuresItems = [
  { path: '/features', label: 'Features List', colorClass: 'text-white w-auto', permission: 'features-list' },
  { path: '/add-features', label: 'Add Feature', colorClass: 'text-white w-auto', permission: 'features-create' },
]
const projectsItems = [
  { path: '/projects', label: 'Projects List', colorClass: 'text-white w-auto', permission: 'projects-list' },
//   { path: '/add-projects', label: 'Add Project', colorClass: 'text-white w-auto', permission: 'projects-create' },
]

const unitViewsItems = [
  { path: '/unit_views', label: 'Unit Views List', colorClass: 'text-white w-auto', permission: 'unit_views-list' },
  { path: '/add-unit_view', label: 'Add Unit View', colorClass: 'text-white w-auto', permission: 'unit_views-create' },
]

const LayoutTypesItems = [
  { path: '/layout_types', label: 'Layout Types List', colorClass: 'text-white w-auto', permission: 'layout_types-list' },
  { path: '/add-layout_type', label: 'Add Layout Type', colorClass: 'text-white w-auto', permission: 'layout_types-create' },
]

const AreasItems = [
  { path: '/areas', label: 'Areas List', colorClass: 'text-white w-auto', permission: 'areas-list' },
  { path: '/add-area', label: 'Add Area', colorClass: 'text-white w-auto', permission: 'areas-create' },
]

const UsersItems = [
  { path: '/users', label: 'Agents List', colorClass: 'text-white w-auto', permission: 'users-list' },
  { path: '/add-user', label: 'Add Agent', colorClass: 'text-white w-auto', permission: 'users-create' },
]

const filteredRolesItems = computed(() => {
  return roleItems.filter(item => {
    if (!item.permission) return true;
    return proxy.$hasPermission(item.permission); 
  });
});

const filteredDevelopersItems = computed(() => {
  return developersItems.filter(item => {
    if (!item.permission) return true;
    return proxy.$hasPermission(item.permission); 
  });
});

const filteredOwnersItems = computed(() => {
  return ownersItems.filter(item => {
    if (!item.permission) return true;
    return proxy.$hasPermission(item.permission); 
  });
});

const filteredPropertyTypesItems = computed(() => {
  return propertyTypesItems.filter(item => {
    if (!item.permission) return true;
    return proxy.$hasPermission(item.permission); 
  });
});
const filteredFeaturesItems = computed(() => {
  return featuresItems.filter(item => {
    if (!item.permission) return true;
    return proxy.$hasPermission(item.permission); 
  });
});
const filteredProjectsItems = computed(() => {
  return projectsItems.filter(item => {
    if (!item.permission) return true;
    return proxy.$hasPermission(item.permission); 
  });
});

const filteredUnitViewsItems = computed(() => {
  return unitViewsItems.filter(item => {
    if (!item.permission) return true;
    return proxy.$hasPermission(item.permission); 
  });
});

const filteredLayoutTypesItems = computed(() => {
  return LayoutTypesItems.filter(item => {
    if (!item.permission) return true;
    return proxy.$hasPermission(item.permission); 
  });
});

const filteredAreasItems = computed(() => {
  return AreasItems.filter(item => {
    if (!item.permission) return true;
    return proxy.$hasPermission(item.permission); 
  });
});

const filteredUsersItems = computed(() => {
  return UsersItems.filter(item => {
    if (!item.permission) return true;
    return proxy.$hasPermission(item.permission); 
  });
});

const {
  isDashboardHome,
  isSidebarModuleActive,
  isSidebarCrmSectionActive,
  isSidebarSubItemActive,
  isMobileDockItemActive,
  rememberListingsPath,
  rememberCrmSection,
} = useLayoutActiveState();

const crmListingsExpanded = ref(false);

const listingsOverviewPath = computed(() =>
  isShowOnlyListing.value ? '/alllisting' : '/alllisting',
);

const listingsSidebarSections = computed(() =>
  buildListingsSidebarSections({
    listings: filteredTableItems.value,
    projects: filteredProjectsItems.value,
    requests: filteredRequestsItems.value,
    developers: filteredDevelopersItems.value,
    owners: filteredOwnersItems.value,
    property_types: filteredPropertyTypesItems.value,
    features: filteredFeaturesItems.value,
    unit_views: filteredUnitViewsItems.value,
    layout_types: filteredLayoutTypesItems.value,
    areas: filteredAreasItems.value,
  })
    .map((section) => ({
      ...section,
      iconSrc: listingsSectionIcon(section.iconKey || section.key),
    }))
    .filter((section) =>
      isAdmin.value || isBranchAdmin.value
        ? true
        : ['listings', 'projects', 'areas'].includes(section.key),
    ),
);

const poppedCountPaths = ref(Object.create(null));
let previousCountMap = null;

function countMapFromSections(sections) {
  const map = Object.create(null);
  for (const section of sections || []) {
    for (const item of section.items || []) {
      map[item.path] = item.count || 0;
    }
  }
  return map;
}

watch(listingsSidebarSections, (sections) => {
  const next = countMapFromSections(sections);
  const popped = Object.create(null);
  if (previousCountMap) {
    const hadRealCounts = Object.values(previousCountMap).some((value) => value > 0);
    if (hadRealCounts) {
      for (const path of Object.keys(next)) {
        if (next[path] !== previousCountMap[path]) popped[path] = next[path];
      }
    }
  }
  previousCountMap = next;
  poppedCountPaths.value = popped;
});

function listingsSectionIcon(key) {
  const map = {
    listings: listingsIcon.value,
    projects: projectsIcon.value,
    requests: requestsIcon.value,
    developers: developerIcon.value,
    owners: ownersIcon.value,
    property_types: propertyIcon.value,
    features: featuresIcon.value,
    unit_views: unitViewIcon.value,
    layout_types: layoutTypeIcon.value,
    areas: locationIcon.value,
  };
  return map[key] || listingsIcon.value;
}

// Sales (or any non-admin) with the projects permission also gets the Listings dropdown.
// filteredProjectsItems is already permission-filtered ('projects-list').
const hasProjectsAccess = computed(() => filteredProjectsItems.value.length > 0);

/** Listings nested submenu — admins + branch admins + anyone with projects permission */
const isListingsDropdownAdmin = computed(() =>
  (isAdmin.value || isBranchAdmin.value || hasProjectsAccess.value) && !isShowOnlyListing.value,
);
// accountant: no Listings anywhere in the nav (router.js also blocks the routes).
const isAccountant = computed(() => user.value?.roles?.includes('accountant') ?? false);

const showCrmListingsDropdown = computed(() =>
  !isAccountant.value &&
  isListingsDropdownAdmin.value &&
  listingsSidebarSections.value.length > 0 &&
  !isShowOnlyListing.value,
);

// Plain "Listings" link / dock tab: only for users holding `listings-list`
// (super admins always pass).
const canListListings = computed(() =>
  !isAccountant.value &&
  (user.value?.roles?.includes('super_admin') || proxy.$hasPermission('listings-list')),
);

const showCrmListingsFlat = computed(() =>
  canListListings.value &&
  !isListingsDropdownAdmin.value &&
  !isShowOnlyListing.value,
);


// CRM sidebar dropdown: hide it entirely when it would have no items inside
// (no Leads/Deals access and no Listings access).
const showCrmDropdown = computed(() =>
  !isHr.value &&
  (canShowLeadsTab.value || showCrmListingsDropdown.value || showCrmListingsFlat.value),
);

// Always the real All Listing page — never the cached/remembered last-visited listings
// path, so the sidebar "Listings" link is predictable regardless of what was last viewed.
const crmListingsFlatPath = computed(() => '/alllisting');
const mainMenuItems = computed(() => {
  const items = [];

  if (isSuperAdmin.value) {
    items.push({ path: '/lead-reports', label: 'Lead Reports', iconSrc: insightsIcon.value });
  }

  if (isSuperAdmin.value) {
    items.push({ path: '/sales-intelligence', label: 'AI Sales Intelligence', iconSrc: insightsIcon.value });
    items.push({ path: '/investment-analysis', label: 'Investment Analysis', iconSrc: insightsIcon.value });
    items.push({ path: '/settings/city-investments', label: 'City Investments', iconSrc: projectsIcon.value });
  }

  // Export Leads (lead search → Excel): super admins + users #30 and #33
  // (route meta allowUser30/allowUser33, ReportController::canExportLeads).
  if (isSuperAdmin.value || [30, 33].includes(Number(user.value?.id))) {
    items.push({ path: '/lead-export', label: 'Export Leads', iconSrc: leadsIcon.value });
  }

  // Lead Pool Assignments report: super admins + user #30 (route meta allowUser30,
  // ReportController::leadPoolAssignmentsReport).
  // `view-lead-pool-report` permission: the same report, own branch only.
  const seesAllReports = isSuperAdmin.value || Number(user.value?.id) === 30;
  const userPermissions = Array.isArray(user.value?.permissions) ? user.value.permissions : [];
  if (seesAllReports || userPermissions.includes('view-lead-pool-report')) {
    items.push({ path: '/lead-pool-report', label: 'Lead Pool Assignments', iconSrc: insightsIcon.value });
  }
  if (seesAllReports) {
    // Owner Financial Intelligence: super admins + user #30 (OwnerFinancialReport::canView).
    items.push({ path: '/owner-financial-intelligence', label: 'Owner Financial Intelligence', iconSrc: dealsIcon.value });
  }

  // Lead Pool Settings (who sees the pool + per-day / per-hour limits): super_admin and
  // user #30 (every agent), or the `manage-lead-pool-settings` permission (own branch) —
  // LeadPoolAssignmentService::canManageSettings.
  {
    const u = user.value || {};
    const r = u.roles || [];
    const p = u.permissions || [];
    const canManageLeadPool = typeof u.can_manage_lead_pool === 'boolean'
      ? u.can_manage_lead_pool
      : Number(u.id) === 30 || r.includes('super_admin') || p.includes('manage-lead-pool-settings');
    if (canManageLeadPool) {
      items.push({ path: '/lead-pool-settings', label: 'Lead Pool Settings', iconSrc: leadsIcon.value });
    }
  }

  if (isAdmin.value) {
    items.push({ path: '/lead-source-report', label: 'Leads by Source', iconSrc: insightsIcon.value });
    items.push({ path: '/settings/lead-scoring', label: 'Lead Scoring', iconSrc: leadsIcon.value });
  }

  // Daily Leads Report (DailyLeadsReport::canView): super_admin (every agent),
  // branch_admin and view-daily-leads-report holders (their own branch).
  const roles = user.value?.roles || [];
  const perms = user.value?.permissions || [];
  if (roles.includes('super_admin') || roles.includes('branch_admin') || perms.includes('view-daily-leads-report')) {
    items.push({ path: '/daily-leads-report', label: 'Daily Leads Report', iconSrc: insightsIcon.value });
  }

  return items;
});

const filteredMainMenuItems = computed(() => mainMenuItems.value.filter((item) => !!item.path));

const settingsSidebarSections = computed(() => {
  const system = [];
  if (isAdmin.value) {
    system.push({ path: '/system-overview', label: 'System Map', iconSrc: dashboardIcon.value });
  }
  if (isSuperAdmin.value) {
    system.push({ path: '/osint-search', label: 'OSINT Search', icon: 'lucide:scan-search' });
    system.push({ path: '/settings/qr-card', label: 'QR Card', icon: 'lucide:qr-code' });
    system.push({ path: '/system-explorer', label: 'System Explorer', icon: 'lucide:map' });
    system.push({ path: '/logs', label: 'Logs', icon: 'lucide:scroll-text' });
    system.push({ path: '/logs/user-history', label: 'User History', icon: 'lucide:user-search' });
    system.push({ path: '/settings/maintenance', label: 'Maintenance Mode', icon: 'lucide:construction' });
    system.push({ path: '/settings/uae-national-day', label: 'UAE National Day', icon: 'lucide:flag' });
    system.push({ path: '/agent-performance', label: 'Agent Performance', iconSrc: agentsIcon.value });
    system.push({ path: '/import-pitrix', label: 'Import Leads', iconSrc: leadsIcon.value });
    system.push({ path: '/sync-bitrix-leads', label: 'Sync Leads', iconSrc: leadsIcon.value });
    system.push({ path: '/sync-responsible', label: 'Sync Responsible', iconSrc: agentsIcon.value });
    system.push({ path: '/settings/background', label: 'Background', icon: 'lucide:image' });
    system.push({ path: '/settings/deal-costs', label: 'Deal Costs', iconSrc: dealsIcon.value });
    system.push({ path: '/settings/user-duplicates-report', label: 'Non-OIA & Duplicate Users', iconSrc: agentsIcon.value });
    system.push({ path: '/settings/stage-duplicates-report', label: 'Stage Lead Duplicates', iconSrc: leadsIcon.value });
    system.push({ path: '/settings/account-emails', label: 'Account Emails', icon: 'lucide:mail' });
    system.push({ path: '/settings/location-tracking', label: 'Location Tracking', icon: 'lucide:map-pin' });
    system.push({ path: '/settings/foreign-access', label: 'Foreign Access Monitor', icon: 'lucide:globe-lock' });
    system.push({ path: '/settings/request-monitor', label: 'Request Monitor', icon: 'lucide:activity' });
    system.push({ path: '/tracking', label: 'Live Watch', icon: 'lucide:radar' });
  }

  // All Chats (every conversation in the system): super_admin only.
  const chat = isSuperAdmin.value
    ? [{ path: '/admin/chat', label: 'All Chats', iconSrc: allChatsIcon.value }]
    : [];

  // Suggestions moved to its own top-level sidebar item (see the standalone <li> right
  // before the Settings dropdown) — for a plain sales user it used to be the only entry
  // here, leaving a one-item "Settings" dropdown; promoting it out lets Settings itself
  // disappear for them (settingsSidebarSections.length > 0 gate below) when nothing else remains.
  const roles = (filteredRolesItems.value || []).map((item) => ({
    ...item,
    iconSrc: item.iconSrc || roleIcon.value,
  }));

  return buildSettingsSidebarSections({
    system,
    roles,
    tools: [],
    insights: filteredMainMenuItems.value,
    chat,
  });
});

// Calculators (ROI / ROE): OIA-only (hidden on Luxvant), and only for users who can see Listings.
const canSeeCalculators = computed(() =>
  !isLuxvantBrand && (canListListings.value || isShowOnlyListing.value),
);

const calculatorMenuItems = computed(() => (!canSeeCalculators.value ? [] : [
  {
    path: '/settings/roi-calculator',
    label: 'ROI',
    name: 'Return on Investment',
    icon: 'lucide:percent',
  },
  {
    path: '/settings/roe-calculator',
    label: 'ROE',
    name: 'Return on Equity',
    icon: 'lucide:trending-up',
  },
]));

const allCalculatorMenuPaths = computed(() => calculatorMenuItems.value.map((i) => i.path));

const allListingsMenuPaths = computed(() =>
  listingsSidebarSections.value.flatMap((s) => s.items.map((i) => i.path)),
);

const allSettingsMenuPaths = computed(() =>
  settingsSidebarSections.value.flatMap((s) => s.items.map((i) => i.path)),
);

function syncViewport() {
  syncMobileViewport();
  if (!isMobileViewport.value) {
    closeMobileDockGroup();
  }
}

const showMobileDockSheet = ref(false);
const activeMobileDockGroup = ref(null);
const mobileDockExpandedSection = ref(null);

const mobileDockItems = computed(() => {
  const moreChildren = [];
  const moreSections = [];

  if (calculatorMenuItems.value.length) {
    moreChildren.push(...calculatorMenuItems.value.map((it) => ({
      path: it.path,
      label: `${it.label} · ${it.name}`,
      icon: it.icon,
    })));
  }

  if (isSuperAdmin.value || isHr.value || user.value?.id === 186) {
    moreChildren.push({ path: '/hr', label: 'HR', iconSrc: hrIcon.value });
  }

  if (isSuperAdmin.value) {
    moreChildren.push({ path: '/daily-motivation', label: 'Daily Message', icon: 'lucide:sunrise' });
  }

  if (filteredUsersItems.value.length) {
    moreChildren.push(...filteredUsersItems.value.map((it) => ({ path: it.path, label: it.label })));
  }

  if (settingsSidebarSections.value.length) {
    moreSections.push(...settingsSidebarSections.value.map((section) => ({
      key: section.key,
      title: section.title,
      items: section.items.map((it) => ({ path: it.path, label: it.label })),
    })));
  }

  if (isAdmin.value && listingsSidebarSections.value.length && isListingsDropdownAdmin.value) {
    moreSections.push({
      key: 'more-listings',
      title: 'Listings',
      iconSrc: listingsIcon.value,
      subsections: listingsSidebarSections.value.map((section) => ({
        key: section.key,
        title: section.title,
        items: section.items.map((it) => ({
          path: it.path,
          label: it.label,
          count: it.count || 0,
        })),
      })),
    });
  }

  const items = [
    {
      path: isShowOnlyListing.value ? '/alllisting' : '/',
      label: 'Home',
      iconSrc: dashboardIcon.value,
    },
  ];

  if ((isAdmin.value && canListListings.value) || isShowOnlyListing.value) {
    items.push({
      path: '/alllisting',
      label: 'Listings',
      iconSrc: listingsIcon.value,
    });
  }

  if (!isShowOnlyListing.value && !isHr.value && canShowLeadsTab.value) {
    items.push({ path: '/kanban', label: 'Leads', iconSrc: leadsIcon.value });

  }
  if (!isShowOnlyListing.value && !isHr.value && canShowLeadsTab.value) {
    items.push({ path: '/kanban_deal', label: 'Deals', iconSrc: dealsIcon.value });
  }
  // Accountant (won-deal commissions + ledger), right after Deals: super admins, or the
  // view-accountant-page permission (AccountingEntry::canAccess on the server).
  if (canSeeAccountant(user.value)) {
    items.push({ path: '/accountant', label: 'Accountant', iconSrc: dealsIcon.value });
  }

  if (moreChildren.length || moreSections.length) {
    items.push({
      key: 'group-more',
      label: 'More',
      iconSrc: featuresIcon.value,
      children: moreChildren,
      sections: moreSections,
    });
  }

  return items;
});

function isDockActive(path) {
  return isMobileDockItemActive(path);
}

function isDockGroupActive(group) {
  if (isDashboardHome.value) return false;
  if (group?.children?.some((child) => isDockActive(child.path))) return true;
  if (group?.sections?.length) {
    return group.sections.some((section) => {
      if (section.subsections?.length) {
        return section.subsections.some((sub) =>
          sub.items?.some((child) => isDockActive(child.path)),
        );
      }
      return section.items?.some((child) => isDockActive(child.path));
    });
  }
  return false;
}

const mobileDockRef = ref(null);
const dockItemRefs = ref([]);
const dockCursorReady = ref(false);
const dockCursorStyle = ref({
  transform: 'translateX(0px)',
  width: '0px',
  opacity: '0',
});

function setDockItemRef(el, index) {
  if (!el) {
    dockItemRefs.value[index] = null;
    return;
  }
  dockItemRefs.value[index] = el.$el ?? el;
}

const manualDockIndex = ref(null);

const activeDockIndex = computed(() => {
  const items = mobileDockItems.value;

  // Dashboard home: always highlight Dashboard tab
  if (isDashboardHome.value) {
    const homeIdx = items.findIndex((it) => it.path === '/' || it.path === '/home');
    if (homeIdx >= 0) return homeIdx;
  }

  const dashboardIdx = items.findIndex((it) => it.path === '/alllisting');
  if (dashboardIdx >= 0 && isDockActive('/alllisting') && !isDockGroupActive(items.find((it) => it.key === 'group-crm'))) {
    return dashboardIdx;
  }

  for (let i = 0; i < items.length; i++) {
    const item = items[i];
    if (item.children || item.sections) {
      if (activeMobileDockGroup.value?.key === item.key) return i;
      if (isDockGroupActive(item)) return i;
    } else if (isDockActive(item.path)) {
      return i;
    }
  }
  return 0;
});

const highlightedDockIndex = computed(() => {
  if (manualDockIndex.value !== null) return manualDockIndex.value;
  return activeDockIndex.value;
});

function isDockItemHighlighted(item, index) {
  return highlightedDockIndex.value === index;
}

function setDockHighlight(index) {
  manualDockIndex.value = index;
  moveDockCursorToIndex(index);
}

function moveDockCursorToIndex(index) {
  requestAnimationFrame(() => {
    const nav = mobileDockRef.value;
    const el = dockItemRefs.value[index];
    if (!nav || !el) return;
    const navRect = nav.getBoundingClientRect();
    const elRect = el.getBoundingClientRect();
    const insetX = 5;
    const pillWidth = Math.max(42, elRect.width - insetX * 2);
    const left = elRect.left - navRect.left + insetX;
    dockCursorStyle.value = {
      transform: `translateX(${left}px)`,
      width: `${pillWidth}px`,
      opacity: '1',
    };
    dockCursorReady.value = true;
  });
}

function onDockButtonClick(item, index) {
  setDockHighlight(index);
  openMobileDockGroup(item, index);
}

function updateDockCursor() {
  moveDockCursorToIndex(highlightedDockIndex.value);
}

function onDockLinkClick(index) {
  closeMobileDockGroup();
  setDockHighlight(index);
}

let dockResizeObserver = null;

function attachDockObservers() {
  updateDockCursor();
  if (typeof ResizeObserver !== 'undefined' && mobileDockRef.value && !dockResizeObserver) {
    dockResizeObserver = new ResizeObserver(() => updateDockCursor());
    dockResizeObserver.observe(mobileDockRef.value);
    dockItemRefs.value.forEach((el) => {
      if (el) dockResizeObserver.observe(el);
    });
  }
}

function detachDockObservers() {
  dockResizeObserver?.disconnect();
  dockResizeObserver = null;
}

watch([mobileDockItems, isMobileViewport], () => {
  dockItemRefs.value = [];
  nextTick(attachDockObservers);
});

watch(activeDockIndex, () => {
  if (manualDockIndex.value === null) {
    nextTick(updateDockCursor);
  }
});

watch(() => route.path, () => {
  manualDockIndex.value = null;
  closeMobileDockGroup();
  closeMobileMenu();
  syncSidebarDropdownFromRoute();
  nextTick(updateDockCursor);
});

async function openMobileDockGroup(group, index) {
  if (group?.key === 'group-crm') {
    openCrmDropdown();
  }
  activeMobileDockGroup.value = group;
  mobileDockExpandedSection.value = group?.sections?.[0]?.key ?? null;
  showMobileDockSheet.value = true;
  moveDockCursorToIndex(index);
  await nextTick();
  updateDockCursor();
}

function closeMobileDockGroup() {
  showMobileDockSheet.value = false;
  activeMobileDockGroup.value = null;
  mobileDockExpandedSection.value = null;
  manualDockIndex.value = null;
  nextTick(updateDockCursor);
}

function toggleMobileDockSection(sectionKey) {
  mobileDockExpandedSection.value =
    mobileDockExpandedSection.value === sectionKey ? null : sectionKey;
}


// Methods
const toggleDropdown = (name) => {
  activeDropdown.value = activeDropdown.value === name ? null : name;
  localStorage.setItem('activeDropdown', activeDropdown.value || '');
  if (activeDropdown.value === 'calculator') {
    prefetchRoutes(allCalculatorMenuPaths.value);
  } else if (activeDropdown.value === 'users') {
    prefetchRoutes(filteredUsersItems.value.map((i) => i.path));
  } else if (activeDropdown.value === 'settings') {
    prefetchRoutes(allSettingsMenuPaths.value);
  }
};

const openCrmDropdown = () => {
  activeDropdown.value = 'crm';
  localStorage.setItem('activeDropdown', 'crm');
  // Prefetch only the two CRM boards — avoid downloading every listings chunk
  // while the user is still deciding / navigating.
  prefetchRoutes(['/kanban', '/kanban_deal']);
};

const closeCrmDropdown = () => {
  activeDropdown.value = null;
  localStorage.removeItem('activeDropdown');
  crmListingsExpanded.value = false;
};

async function goToCrmSection(section) {
  rememberCrmSection(section);
  activeDropdown.value = 'crm';
  localStorage.setItem('activeDropdown', 'crm');
  crmListingsExpanded.value = false;
  if (isCompactNav.value) closeMobileMenu();

  if (section === CRM_SECTIONS.LEAD) {
    localStorage.setItem('kanban_active_tab', 'leads');
    if (route.path !== '/kanban') {
      await Promise.all([
        import('@/pages/kanban.vue'),
        import('@/components/kanban/leadList/leads.vue'),
      ]);
      router.push('/kanban');
    }
    window.dispatchEvent(new CustomEvent('kanban-tab-change', { detail: 'leads' }));
    return;
  }

  if (section === CRM_SECTIONS.DEAL) {
    localStorage.setItem('kanban_active_tab', 'deals');
    if (route.path !== '/kanban_deal') {
      startNavProgress();
      router.push('/kanban_deal');
    }
    window.dispatchEvent(new CustomEvent('kanban-tab-change', { detail: 'deals' }));
    const dealType = localStorage.getItem('kanban_deal_type') || 'primary';
    window.dispatchEvent(new CustomEvent('kanban-deal-type-change', { detail: dealType }));
  }
}

async function goToListingsItem(path) {
  rememberCrmSection(CRM_SECTIONS.LISTINGS);
  rememberListingsPath(path);
  activeDropdown.value = 'crm';
  localStorage.setItem('activeDropdown', 'crm');
  if (isCompactNav.value) closeMobileMenu();
  if (route.path !== path) {
    startNavProgress();
    router.push(path);
  }
}

async function goToCrmListingsFlat() {
  rememberCrmSection(CRM_SECTIONS.LISTINGS);
  rememberListingsPath(crmListingsFlatPath.value);
  activeDropdown.value = 'crm';
  localStorage.setItem('activeDropdown', 'crm');
  crmListingsExpanded.value = false;
  if (route.path !== crmListingsFlatPath.value) {
    startNavProgress();
    router.push(crmListingsFlatPath.value);
  }
}

const showTabLeads = computed(() => canShowLeadsTab.value && !isShowOnlyListing.value && !isHr.value);
const showTabListings = computed(() =>
  !isHr.value && (showCrmListingsDropdown.value || showCrmListingsFlat.value || isShowOnlyListing.value),
);
// accountant: sees Converted-stage leads but never creates leads.
const canCreateLead = computed(() => showTabLeads.value && !user.value?.roles?.includes('accountant'));
const canCreateListing = computed(() => {
  if (isShowOnlyListing.value) return false;
  if (!proxy?.$hasPermission) return true;
  return proxy.$hasPermission('listings-create');
});
const showCreateAction = computed(() => canCreateLead.value || canCreateListing.value);
const compactHomePath = computed(() => (isShowOnlyListing.value ? '/alllisting' : '/'));
const showCreateSheet = ref(false);
const showMoreSheet = ref(false);
const moreOpenGroup = ref(null);
const moreSheetScrollRef = ref(null);
const moreSettingsGroupRef = ref(null);
let pendingCreateLead = false;

const isHomeTabActive = computed(() => {
  if (isShowOnlyListing.value) return route.path === '/alllisting';
  return isDashboardHome.value;
});

const isCoreDockLeadsActive = computed(() => {
  const p = route.path;
  return p === '/kanban' || (p.startsWith('/kanban/') && !p.startsWith('/kanban_deal'));
});

const isCoreDockListingsActive = computed(() => {
  if (route.path.startsWith('/property-details')) return true;
  return resolveCrmSection(route.path) === CRM_SECTIONS.LISTINGS;
});

const isListingsTabActive = computed(() => {
  if (isShowOnlyListing.value && route.path === '/alllisting') return false;
  return isCoreDockListingsActive.value;
});

function onCoreDockLeadsClick() {
  rememberCrmSection(CRM_SECTIONS.LEAD);
  localStorage.setItem('kanban_active_tab', 'leads');
  window.dispatchEvent(new CustomEvent('kanban-tab-change', { detail: 'leads' }));
}

function onCoreDockListingsClick() {
  rememberCrmSection(CRM_SECTIONS.LISTINGS);
  rememberListingsPath(crmListingsFlatPath.value);
}

function onMobileSidebarNavClick(event) {
  if (!isCompactNav.value) return;
  const link = event.target.closest('a.sidebar-nav-link, .sidebar-menu a[href]');
  if (!link) return;
  const href = link.getAttribute('href') || '';
  if (href.startsWith('javascript') || href === '#') return;
  closeMobileMenu();
}

function closeCreateSheet() {
  showCreateSheet.value = false;
}

function closeMoreSheet() {
  showMoreSheet.value = false;
  moreOpenGroup.value = null;
}

function logoutFromMore() {
  closeMoreSheet();
  resetSidebarLayout();
  clearAuthToken();
  localStorage.removeItem('user');
  localStorage.removeItem('refreshToken');
  localStorage.removeItem('searchFilters');
  localStorage.removeItem('listingSearchFilters');
  localStorage.removeItem('impersonator_token');
  localStorage.removeItem('impersonator_user');
  document.cookie = 'token=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/';
  document.cookie = 'access_token=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/';
  Object.keys(localStorage)
    .filter((key) => key.startsWith('kanban_leads_stages_cache_v2'))
    .forEach((key) => localStorage.removeItem(key));
  router.push('/sign-in');
}

function toggleMoreGroup(key) {
  const opening = moreOpenGroup.value !== key;
  moreOpenGroup.value = opening ? key : null;
  if (!opening) return;
  nextTick(() => {
    const scrollEl = moreSheetScrollRef.value;
    if (!scrollEl) return;
    const panel = scrollEl.querySelector('.mobile-more-subpanel');
    if (!panel) return;
    const scrollRect = scrollEl.getBoundingClientRect();
    const panelRect = panel.getBoundingClientRect();
    const overflow = panelRect.bottom - scrollRect.bottom + 12;
    if (overflow > 0) {
      scrollEl.scrollBy({ top: Math.min(overflow, 160), behavior: 'smooth' });
    }
  });
}

function toggleCreateSheet() {
  if (isMobileMenuOpen.value) closeMobileMenu();
  showMoreSheet.value = false;
  showCreateSheet.value = !showCreateSheet.value;
}

function onTabNavigate(navigate, event) {
  showCreateSheet.value = false;
  if (isMobileMenuOpen.value) closeMobileMenu();
  navigate(event);
}

function onTabHome(navigate, event) {
  onTabNavigate(navigate, event);
}

function onTabLeads(navigate, event) {
  onCoreDockLeadsClick();
  onTabNavigate(navigate, event);
}

function onTabListings(navigate, event) {
  onCoreDockListingsClick();
  onTabNavigate(navigate, event);
}

function onTabMore() {
  showCreateSheet.value = false;
  if (isMobileViewport.value) {
    if (isMobileMenuOpen.value) closeMobileMenu();
    showMoreSheet.value = !showMoreSheet.value;
    if (!showMoreSheet.value) moreOpenGroup.value = null;
    return;
  }
  showMoreSheet.value = false;
  toggleMobileMenu();
}

const mobileTabBarRef = ref(null);
const tabHomeRef = ref(null);
const tabLeadsRef = ref(null);
const tabListingsRef = ref(null);
const tabMoreRef = ref(null);
const tabBeadOn = ref(false);
const tabDragging = ref(false);
const tabBeadStyle = ref({ transform: 'translate3d(0px, 0px, 0)' });
const plateW = ref(320);
const plateH = ref(62);
const platePath = ref('M 24 0 H 296 A 24 24 0 0 1 320 24 V 38 A 24 24 0 0 1 296 62 H 24 A 24 24 0 0 1 0 38 V 24 A 24 24 0 0 1 24 0 Z');
const dragPreviewKey = ref(null);
const BEAD_R = 22;
const BEAD_Y = 2;
const SHOULDER = 16;
let tabBeadX = 0;
let tabBarObserver = null;
let tabBarObserved = null;
let beadAnim = 0;
let snapKey = null;
let beadPointer = null;
let beadGrabbed = false;
let beadStartX = 0;
let centerCache = [];
const TAB_META = {
  home: { icon: 'lucide:layout-grid', label: 'Home' },
  leads: { icon: 'lucide:inbox', label: 'Leads' },
  listings: { icon: 'lucide:building-2', label: 'Listings' },
  more: { icon: 'lucide:sparkles', label: 'More' },
};

const activeTabKey = computed(() => {
  if (!isCompactNav.value) return null;
  const moreOpen = isMobileViewport.value ? showMoreSheet.value : isMobileMenuOpen.value;
  if (moreOpen) return 'more';
  if (showTabListings.value && isListingsTabActive.value && !isMobileMenuOpen.value) return 'listings';
  if (showTabLeads.value && isCoreDockLeadsActive.value && !isMobileMenuOpen.value) return 'leads';
  if (isHomeTabActive.value) return 'home';
  return null;
});

const shownTabKey = computed(() => dragPreviewKey.value || activeTabKey.value);
const beadIcon = computed(() => TAB_META[shownTabKey.value]?.icon || TAB_META.home.icon);
const beadLabel = computed(() => TAB_META[shownTabKey.value]?.label || '');

const tabBeadLayoutKey = computed(() => [
  activeTabKey.value || '',
  showTabLeads.value ? '1' : '0',
  showTabListings.value ? '1' : '0',
  showCreateAction.value ? '1' : '0',
  isCompactNav.value ? '1' : '0',
].join('|'));

function tabTargetEl(key) {
  if (key === 'home') return tabHomeRef.value;
  if (key === 'leads') return tabLeadsRef.value;
  if (key === 'listings') return tabListingsRef.value;
  if (key === 'more') return tabMoreRef.value;
  return null;
}

function tabMotionReduced() {
  return typeof window !== 'undefined'
    && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function roundPath(value) {
  return Math.round(value * 10) / 10;
}

function shoulderReach(s, rB, by) {
  const gap = s - by;
  const hyp = s + rB;
  const inner = hyp * hyp - gap * gap;
  return inner > 0 ? Math.sqrt(inner) : 0;
}

function fitShoulder(maxReach) {
  if (shoulderReach(SHOULDER, BEAD_R, BEAD_Y) <= maxReach) return SHOULDER;
  let lo = 6;
  let hi = SHOULDER;
  let best = 6;
  for (let i = 0; i < 8; i += 1) {
    const mid = (lo + hi) / 2;
    if (shoulderReach(mid, BEAD_R, BEAD_Y) <= maxReach) {
      best = mid;
      lo = mid;
    } else {
      hi = mid;
    }
  }
  return best;
}

function plainPlate(w, h) {
  const rad = Math.min(24, h / 2 - 1);
  return [
    `M ${rad} 0`,
    `H ${roundPath(w - rad)}`,
    `A ${rad} ${rad} 0 0 1 ${roundPath(w)} ${rad}`,
    `V ${roundPath(h - rad)}`,
    `A ${rad} ${rad} 0 0 1 ${roundPath(w - rad)} ${roundPath(h)}`,
    `H ${rad}`,
    `A ${rad} ${rad} 0 0 1 0 ${roundPath(h - rad)}`,
    `V ${rad}`,
    `A ${rad} ${rad} 0 0 1 ${rad} 0`,
    'Z',
  ].join(' ');
}

function meniscusPlate(w, h, cx, velocity) {
  const rad = Math.min(24, h / 2 - 1);
  const mag = Math.max(0, Math.min(1, Math.abs(velocity) / 14));
  const eq = Math.sign(velocity) || 0;
  const roomL = Math.max(8, cx - (rad + 8));
  const roomR = Math.max(8, w - (rad + 8) - cx);
  const sL = fitShoulder(roomL) * (1 + 0.05 * mag + 0.28 * eq);
  const sR = fitShoulder(roomR) * (1 + 0.05 * mag - 0.28 * eq);
  const reachL = Math.min(shoulderReach(sL, BEAD_R, BEAD_Y), roomL);
  const reachR = Math.min(shoulderReach(sR, BEAD_R, BEAD_Y), roomR);
  const left = cx - reachL;
  const right = cx + reachR;
  const leftTan = tangentPoint(cx, -1, sL, reachL);
  const rightTan = tangentPoint(cx, 1, sR, reachR);
  return [
    `M ${rad} 0`,
    `L ${roundPath(left)} 0`,
    `A ${roundPath(sL)} ${roundPath(sL)} 0 0 1 ${roundPath(leftTan.x)} ${roundPath(leftTan.y)}`,
    `A ${BEAD_R} ${BEAD_R} 0 0 0 ${roundPath(rightTan.x)} ${roundPath(rightTan.y)}`,
    `A ${roundPath(sR)} ${roundPath(sR)} 0 0 1 ${roundPath(right)} 0`,
    `L ${roundPath(w - rad)} 0`,
    `A ${rad} ${rad} 0 0 1 ${roundPath(w)} ${rad}`,
    `L ${roundPath(w)} ${roundPath(h - rad)}`,
    `A ${rad} ${rad} 0 0 1 ${roundPath(w - rad)} ${roundPath(h)}`,
    `L ${rad} ${roundPath(h)}`,
    `A ${rad} ${rad} 0 0 1 0 ${roundPath(h - rad)}`,
    `L 0 ${rad}`,
    `A ${rad} ${rad} 0 0 1 ${rad} 0`,
    'Z',
  ].join(' ');
}

function tangentPoint(cx, side, s, reach) {
  const scx = cx + side * reach;
  const scy = s;
  const dx = cx - scx;
  const dy = BEAD_Y - scy;
  const len = Math.hypot(dx, dy) || 1;
  return {
    x: scx + (dx / len) * s,
    y: scy + (dy / len) * s,
  };
}

function clampBeadX(cx, width) {
  const pad = 34;
  return Math.min(width - pad, Math.max(pad, cx));
}

function refreshCenters() {
  const nav = mobileTabBarRef.value;
  if (!nav) {
    centerCache = [];
    return centerCache;
  }
  const navRect = nav.getBoundingClientRect();
  centerCache = ['home', 'leads', 'listings', 'more'].map((key) => {
    const el = tabTargetEl(key);
    if (!el) return null;
    const rect = el.getBoundingClientRect();
    if (rect.width < 2) return null;
    return { key, x: rect.left - navRect.left + rect.width / 2 };
  }).filter(Boolean);
  return centerCache;
}

function nearestTab(cx) {
  let best = null;
  let bestDist = Infinity;
  centerCache.forEach((item) => {
    const dist = Math.abs(item.x - cx);
    if (dist < bestDist) {
      bestDist = dist;
      best = item;
    }
  });
  return best;
}

function renderBead(cx, velocity = 0) {
  const nav = mobileTabBarRef.value;
  if (!nav) return;
  const width = nav.clientWidth;
  const height = nav.clientHeight;
  if (width < 8 || height < 8) return;
  const x = clampBeadX(cx, width);
  plateW.value = width;
  plateH.value = height;
  platePath.value = meniscusPlate(width, height, x, velocity);
  tabBeadX = x;
  tabBeadOn.value = true;
  const size = BEAD_R * 2;
  tabBeadStyle.value = {
    width: `${size}px`,
    height: `${size}px`,
    transform: `translate3d(${x - BEAD_R}px, ${BEAD_Y - BEAD_R}px, 0)`,
  };
}

function renderPlainPlate() {
  const nav = mobileTabBarRef.value;
  if (!nav) return;
  const width = nav.clientWidth;
  const height = nav.clientHeight;
  if (width < 8 || height < 8) return;
  plateW.value = width;
  plateH.value = height;
  platePath.value = plainPlate(width, height);
}

function stopBeadAnim() {
  if (beadAnim) cancelAnimationFrame(beadAnim);
  beadAnim = 0;
}

function easeOutBack(t) {
  const c1 = 1.35;
  const c3 = c1 + 1;
  return 1 + c3 * (t - 1) ** 3 + c1 * (t - 1) ** 2;
}

function animateBeadTo(x, key) {
  stopBeadAnim();
  snapKey = key || null;
  if (tabMotionReduced()) {
    renderBead(x, 0);
    snapKey = null;
    return;
  }
  const from = tabBeadX || x;
  const start = performance.now();
  const duration = 260;
  const step = (now) => {
    const t = Math.min(1, (now - start) / duration);
    const eased = t === 1 ? 1 : easeOutBack(t);
    const next = from + (x - from) * eased;
    renderBead(next, next - tabBeadX);
    if (t < 1) beadAnim = requestAnimationFrame(step);
    else {
      beadAnim = 0;
      snapKey = null;
      renderBead(x, 0);
    }
  };
  beadAnim = requestAnimationFrame(step);
}

function placeTabBead({ instant = false } = {}) {
  if (tabDragging.value) return;
  if (snapKey && snapKey === activeTabKey.value && !instant) return;
  snapKey = null;
  refreshCenters();
  const center = centerCache.find((item) => item.key === activeTabKey.value);
  if (!center) {
    tabBeadOn.value = false;
    stopBeadAnim();
    renderPlainPlate();
    return;
  }
  if (instant || tabMotionReduced() || !tabBeadOn.value || Math.abs(center.x - tabBeadX) < 0.5) {
    stopBeadAnim();
    renderBead(center.x, 0);
    return;
  }
  animateBeadTo(center.x, activeTabKey.value);
}

function focusTab(key) {
  if (!key) return;
  if (key === 'more') {
    showCreateSheet.value = false;
    const open = isMobileViewport.value ? showMoreSheet.value : isMobileMenuOpen.value;
    if (!open) onTabMore();
    return;
  }
  showCreateSheet.value = false;
  closeMoreSheet();
  if (isMobileMenuOpen.value) closeMobileMenu();
  if (key === 'home') {
    const path = compactHomePath.value;
    if (route.path !== path) {
      startNavProgress();
      router.push(path);
    }
    return;
  }
  if (key === 'leads') {
    onCoreDockLeadsClick();
    if (route.path !== '/kanban') {
      startNavProgress();
      router.push('/kanban');
    }
    return;
  }
  if (key === 'listings') {
    onCoreDockListingsClick();
    const path = crmListingsFlatPath.value;
    if (route.path !== path) {
      startNavProgress();
      router.push(path);
    }
  }
}

function onBeadPointerDown(event) {
  if (event.button != null && event.button !== 0) return;
  const bead = event.currentTarget;
  beadPointer = event.pointerId;
  beadGrabbed = false;
  beadStartX = event.clientX;
  tabDragging.value = true;
  stopBeadAnim();
  snapKey = null;
  refreshCenters();
  try {
    bead.setPointerCapture(event.pointerId);
  } catch {
    /* pointer capture is optional */
  }
}

function onBeadPointerMove(event) {
  if (!tabDragging.value || event.pointerId !== beadPointer) return;
  const nav = mobileTabBarRef.value;
  if (!nav) return;
  if (!beadGrabbed && Math.abs(event.clientX - beadStartX) < 6) return;
  beadGrabbed = true;
  const rect = nav.getBoundingClientRect();
  const cx = clampBeadX(event.clientX - rect.left, rect.width);
  const nearest = nearestTab(cx);
  if (nearest) dragPreviewKey.value = nearest.key;
  renderBead(cx, cx - tabBeadX);
}

function onBeadPointerUp(event) {
  if (!tabDragging.value || (beadPointer != null && event.pointerId !== beadPointer)) return;
  const key = beadGrabbed ? (dragPreviewKey.value || nearestTab(tabBeadX)?.key) : null;
  tabDragging.value = false;
  beadPointer = null;
  dragPreviewKey.value = null;
  beadGrabbed = false;
  if (!key) return;
  const center = centerCache.find((item) => item.key === key) || nearestTab(tabBeadX);
  if (center) animateBeadTo(center.x, key);
  focusTab(key);
}

function onBeadKeydown(event) {
  if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
  event.preventDefault();
  refreshCenters();
  const index = centerCache.findIndex((item) => item.key === shownTabKey.value);
  const next = centerCache[index + (event.key === 'ArrowRight' ? 1 : -1)];
  if (!next) return;
  animateBeadTo(next.x, next.key);
  focusTab(next.key);
}

function bindTabBarObserver() {
  const nav = mobileTabBarRef.value;
  if (!nav || typeof ResizeObserver === 'undefined') {
    tabBarObserver?.disconnect();
    tabBarObserver = null;
    tabBarObserved = null;
    return;
  }
  if (tabBarObserver && tabBarObserved === nav) return;
  tabBarObserver?.disconnect();
  tabBarObserved = nav;
  tabBarObserver = new ResizeObserver(() => {
    placeTabBead({ instant: true });
  });
  tabBarObserver.observe(nav);
}

function releaseTabBarObserver() {
  tabBarObserver?.disconnect();
  tabBarObserver = null;
  tabBarObserved = null;
  stopBeadAnim();
}

watch(tabBeadLayoutKey, (next, prev) => {
  const nextKey = String(next).split('|')[0];
  const prevKey = prev == null ? nextKey : String(prev).split('|')[0];
  const keyChanged = nextKey !== prevKey;
  nextTick(() => {
    placeTabBead({ instant: !keyChanged });
    bindTabBarObserver();
  });
});

async function onMoreHome() {
  closeMoreSheet();
  const path = compactHomePath.value;
  if (route.path !== path) {
    startNavProgress();
    await router.push(path);
  }
}

async function onMoreLead() {
  closeMoreSheet();
  await goToCrmSection(CRM_SECTIONS.LEAD);
}

async function onMoreDeal() {
  closeMoreSheet();
  await goToCrmSection(CRM_SECTIONS.DEAL);
}

async function onMoreListingsFlat() {
  closeMoreSheet();
  await goToCrmListingsFlat();
}

async function onMoreListingItem(path) {
  closeMoreSheet();
  await goToListingsItem(path);
}

async function onMoreGo(path) {
  closeMoreSheet();
  closeMobileMenu();
  if (route.path !== path) {
    startNavProgress();
    await router.push(path);
  }
}

function dispatchCreateLead() {
  window.dispatchEvent(new CustomEvent('kanban-tab-change', { detail: 'leads' }));
  window.dispatchEvent(new CustomEvent('kanban-create-new', { detail: 'leads' }));
}

function scheduleCreateLeadModal() {
  let tries = 0;
  const tick = () => {
    if (document.getElementById('create-lead-modal')) return;
    dispatchCreateLead();
    tries += 1;
    if (tries < 10) window.setTimeout(tick, 100);
  };
  window.setTimeout(tick, 40);
}

async function onCreateLead() {
  showCreateSheet.value = false;
  closeMobileMenu();
  rememberCrmSection(CRM_SECTIONS.LEAD);
  localStorage.setItem('kanban_active_tab', 'leads');
  if (route.path === '/kanban') {
    dispatchCreateLead();
    return;
  }
  pendingCreateLead = true;
  startNavProgress();
  try {
    await router.push('/kanban');
  } catch {
    pendingCreateLead = false;
  }
}

async function onCreateListing() {
  showCreateSheet.value = false;
  closeMobileMenu();
  rememberCrmSection(CRM_SECTIONS.LISTINGS);
  rememberListingsPath('/property-form');
  if (route.path !== '/property-form') {
    startNavProgress();
    await router.push('/property-form');
  }
}

function onCreateSheetKey(event) {
  if (event.key !== 'Escape') return;
  if (showMoreSheet.value) closeMoreSheet();
  else closeCreateSheet();
}

watch([showCreateSheet, showMoreSheet], ([createOpen, moreOpen]) => {
  if (createOpen || moreOpen) window.addEventListener('keydown', onCreateSheetKey);
  else window.removeEventListener('keydown', onCreateSheetKey);
});

watch(isCompactNav, (compact) => {
  if (!compact) showCreateSheet.value = false;
});

watch(isMobileViewport, (mobile) => {
  if (!mobile) closeMoreSheet();
});

watch(() => route.path, (path) => {
  showCreateSheet.value = false;
  closeMoreSheet();
  if (!pendingCreateLead) return;
  if (path !== '/kanban') {
    pendingCreateLead = false;
    return;
  }
  pendingCreateLead = false;
  scheduleCreateLeadModal();
});

const handleCrmClick = () => {
  expandSidebarDesktop();
  if (activeDropdown.value === 'crm') {
    closeCrmDropdown();
    return;
  }
  openCrmDropdown();
  crmListingsExpanded.value = false;
};

const handleCrmListingsClick = () => {
  if (isMobileViewport.value) {
    crmListingsExpanded.value = !crmListingsExpanded.value;
    return;
  }
  crmListingsExpanded.value = !crmListingsExpanded.value;
};

const handleMobileDrawerClose = () => {
  if (isMobileViewport.value && crmListingsExpanded.value && showCrmListingsDropdown.value) {
    crmListingsExpanded.value = false;
    return;
  }
  closeMobileMenu();
};

const SIDEBAR_MENU_EASE = 'cubic-bezier(0.22, 1, 0.36, 1)';

function sidebarMotionOk() {
  return typeof window === 'undefined' || !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function nextSidebarMotion(el) {
  el._sidebarMotion = (el._sidebarMotion || 0) + 1;
  return el._sidebarMotion;
}

function clearSidebarMotion(el) {
  el.style.height = '';
  el.style.opacity = '';
  el.style.transition = '';
  el.style.overflow = '';
}

function bindSidebarMotionEnd(el, fallbackMs, done) {
  let settled = false;
  const finish = (event) => {
    if (settled) return;
    if (event && event.target !== el) return;
    if (event && event.propertyName !== 'height') return;
    settled = true;
    el.removeEventListener('transitionend', finish);
    window.clearTimeout(timer);
    done();
  };
  const timer = window.setTimeout(finish, fallbackMs);
  el.addEventListener('transitionend', finish);
  return finish;
}

function beforeEnter(el) {
  if (!sidebarMotionOk()) return;
  nextSidebarMotion(el);
  el.style.height = '0px';
  el.style.opacity = '0';
  el.style.overflow = 'hidden';
}

function enter(el, done) {
  if (!sidebarMotionOk()) {
    clearSidebarMotion(el);
    done();
    return;
  }
  const token = el._sidebarMotion;
  el._sidebarPhaseToken = token;
  el.style.transition = `height 220ms ${SIDEBAR_MENU_EASE}, opacity 160ms ease`;
  const finish = bindSidebarMotionEnd(el, 320, done);
  requestAnimationFrame(() => {
    if (el._sidebarMotion !== token) {
      finish();
      return;
    }
    const target = el.scrollHeight;
    if (!target) {
      finish();
      return;
    }
    el.style.height = `${target}px`;
    el.style.opacity = '1';
  });
}

function afterEnter(el) {
  if (el._sidebarPhaseToken !== el._sidebarMotion) return;
  clearSidebarMotion(el);
}

function beforeLeave(el) {
  if (!sidebarMotionOk()) return;
  nextSidebarMotion(el);
  el.style.height = `${el.scrollHeight}px`;
  el.style.opacity = '1';
  el.style.overflow = 'hidden';
}

function leave(el, done) {
  if (!sidebarMotionOk()) {
    done();
    return;
  }
  const token = el._sidebarMotion;
  el._sidebarPhaseToken = token;
  el.style.transition = `height 180ms ${SIDEBAR_MENU_EASE}, opacity 140ms ease`;
  const finish = bindSidebarMotionEnd(el, 280, done);
  requestAnimationFrame(() => {
    if (el._sidebarMotion !== token) {
      finish();
      return;
    }
    el.style.height = '0px';
    el.style.opacity = '0';
  });
}

function afterLeave(el) {
  if (el._sidebarPhaseToken !== el._sidebarMotion) return;
  clearSidebarMotion(el);
}

function syncSidebarDropdownFromRoute() {
  if (isDashboardHome.value) {
    if (!['crm', 'calculator', 'settings', 'users'].includes(activeDropdown.value)) {
      activeDropdown.value = null;
      localStorage.removeItem('activeDropdown');
    }
    return;
  }

  const crmSection = resolveCrmSection(route.path);
  if (crmSection) {
    openCrmDropdown();
    crmListingsExpanded.value =
      showCrmListingsDropdown.value &&
      crmSection === CRM_SECTIONS.LISTINGS &&
      !isMobileViewport.value;
    if (crmSection === CRM_SECTIONS.LISTINGS) {
      rememberListingsPath(route.path);
    }
    rememberCrmSection(crmSection);
    return;
  }
  if (allCalculatorMenuPaths.value.some((p) => isSidebarSubItemActive(p))) {
    activeDropdown.value = 'calculator';
    localStorage.setItem('activeDropdown', 'calculator');
    return;
  }
  if (allSettingsMenuPaths.value.some((p) => isSidebarSubItemActive(p))) {
    activeDropdown.value = 'settings';
    localStorage.setItem('activeDropdown', 'settings');
    return;
  }
  if (filteredUsersItems.value.some((item) => isSidebarSubItemActive(item.path))) {
    activeDropdown.value = 'users';
    localStorage.setItem('activeDropdown', 'users');
    return;
  }

  activeDropdown.value = null;
  localStorage.removeItem('activeDropdown');
}

watch(isDashboardHome, (onHome) => {
  if (!onHome) return;
  // Keep dropdown open if user explicitly opened it from dashboard
  if (['crm', 'calculator', 'settings', 'users'].includes(activeDropdown.value)) return;
  activeDropdown.value = null;
  localStorage.removeItem('activeDropdown');
});

watch(isMobileMenuOpen, (open) => {
  if (!open) crmListingsExpanded.value = false;
});

onMounted(() => {
  syncViewport();
  window.addEventListener('resize', syncViewport);
  window.addEventListener('resize', updateDockCursor, { passive: true });
  if (localStorage.getItem('activeDropdown') === 'listings') {
    localStorage.setItem('activeDropdown', 'crm');
  }
  syncSidebarDropdownFromRoute();
  fetchCounts().catch(() => {});
  startPolling();
  nextTick(() => {
    attachDockObservers();
    placeTabBead({ instant: true });
    bindTabBarObserver();
  });

  // Warm primary CRM boards after first paint — one at a time so we don't
  // saturate the network before the user clicks.
  const warm = () => prefetchRoute('/kanban');
  const warmMore = () => {
    prefetchRoute('/kanban_deal');
    prefetchRoute('/alllisting');
  };
  if (typeof window.requestIdleCallback === 'function') {
    window.requestIdleCallback(warm, { timeout: 3000 });
    window.requestIdleCallback(warmMore, { timeout: 6000 });
  } else {
    window.setTimeout(warm, 1500);
    window.setTimeout(warmMore, 3500);
  }
});

onUnmounted(() => {
  stopPolling();
  window.removeEventListener('resize', syncViewport);
  window.removeEventListener('resize', updateDockCursor);
  window.removeEventListener('keydown', onCreateSheetKey);
  detachDockObservers();
  releaseTabBarObserver();
});

</script>
<style scoped>
/* 1. Default / open sidebar: frosted so system background shows */
.sidebar {
  display: flex;
  flex-direction: column;
  background: rgba(255, 255, 255, 0.72) !important;
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  border-color: rgba(232, 234, 239, 0.8) !important;
  z-index: 1100 !important;
  position: fixed;
}

.sidebar-menu-area {
  position: relative;
  z-index: 1201;
  display: flex;
  flex-direction: column;
  flex: 1;
  min-height: 0;
}

.sidebar-menu {
  display: flex;
  flex-direction: column;
  flex: 1;
  min-height: 0;
  list-style: none;
}

.sidebar-menu,
.sidebar-submenu,
.sidebar-menu li,
.sidebar-submenu li {
  /* display:flex on the <ul> suppresses the native bullet in Chrome, but not reliably in
     iOS Safari — there it can still render a marker dot next to the icon on every row,
     which looks like a second icon. */
  list-style: none;
}

.sidebar-submenu {
  position: relative;
  z-index: 1202;
}

/* Direct CRM submenu only — do not force nested Listings submenu open */
.sidebar:not(.active) .sidebar-menu > li.dropdown.open > .sidebar-submenu--crm,
.sidebar:not(.active) .sidebar-menu > li.dropdown.dropdown-open > .sidebar-submenu--crm {
  display: block !important;
  visibility: visible !important;
}

.sidebar-submenu__nested:not(.open):not(.dropdown-open) .sidebar-submenu--nested:not(.v-leave-active):not(.v-enter-active) {
  display: none !important;
}

.sidebar-submenu__nested.open .sidebar-submenu--nested,
.sidebar-submenu__nested.dropdown-open .sidebar-submenu--nested {
  display: block !important;
  visibility: visible !important;
}

.sidebar-header {
  padding: 0.25rem 0;
  min-height: 40px;
  box-sizing: border-box;
  justify-content: stretch;
  align-items: center;
  background: transparent;
  border-bottom: 1px solid #eef0f4;
}

aside.sidebar {
  display: flex;
  flex-direction: column;
  background: #ffffff !important;
  border-radius: 28px !important;
  overflow: visible !important;
  box-shadow: 0 12px 32px rgba(76, 29, 149, 0.08) !important;
}

.sidebar-brand {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  padding: 14px 16px 6px;
  min-height: 0;
}

.sidebar-brand__mark {
  width: 86px;
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
}

.sidebar-brand--luxvant .sidebar-brand__mark {
  /* Wide wordmark (≈3.25:1) — do not clip inside the 86px OIA mark box. */
  width: 100%;
  max-width: 168px;
  overflow: visible;
}

.sidebar-brand__logo {
  width: 86px;
  height: auto;
  display: block;
  object-fit: contain;
}

.sidebar-brand__logo--luxvant {
  width: auto;
  max-width: 168px;
  height: auto;
  max-height: 44px;
  object-fit: contain;
  object-position: center center;
}

.sidebar-brand--collapsed {
  min-height: 0;
  padding: 16px 0 10px;
}

.sidebar-brand--collapsed .sidebar-brand__mark {
  width: 28px;
  height: 26px;
  flex: 0 0 28px;
  overflow: hidden;
  background: var(--sidebar-collapsed-logo, url('/assets/images/auth/oia-properties-logo.svg')) center top / 49px auto no-repeat;
}

.sidebar-brand--luxvant.sidebar-brand--collapsed .sidebar-brand__mark {
  width: 30px;
  height: 30px;
  flex: 0 0 30px;
  background: var(--sidebar-collapsed-logo, url('/assets/images/brands/luxvant/logo-mark.svg')) center / contain no-repeat;
}

.sidebar-brand--collapsed .sidebar-brand__logo {
  display: none;
}

.sidebar-brand--opens {
  cursor: pointer;
}

.sidebar-edge-toggle {
  position: absolute;
  top: 18px;
  inset-inline-end: -12px;
  transform: none;
  z-index: 40;
  width: 26px;
  height: 26px;
  border-radius: 50%;
  border: 1px solid #eceef2;
  background: #fff;
  color: #171717;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  box-shadow: 0 2px 8px rgba(17, 17, 17, 0.08);
  padding: 0;
  pointer-events: auto;
}

.sidebar-edge-toggle iconify-icon {
  font-size: 14px;
  display: inline-flex;
  pointer-events: none;
}

.sidebar-edge-toggle:hover {
  color: #171717;
  border-color: #e5e7eb;
  background: #f3f4f6;
}

.sidebar-menu-area {
  flex: 1 1 auto;
  height: auto !important;
  min-height: 0;
}

.sidebar-user {
  flex: 0 0 auto;
  display: flex;
  align-items: center;
  gap: 10px;
  margin: 8px 10px 14px;
  padding: 8px 10px;
  border-radius: 14px;
  background: #f3f4f6;
}

.sidebar-user--collapsed {
  justify-content: center;
  margin-inline: 6px;
  padding: 8px 0;
  background: transparent;
}

.sidebar-user__avatar {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  object-fit: cover;
  flex-shrink: 0;
}

.sidebar-user__avatar--fallback {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: var(--gradient-primary);
  color: #ffffff;
  font-size: 12px;
  font-weight: 700;
}

.sidebar-user__qr {
  flex: 0 0 auto;
  width: 34px;
  height: 34px;
  margin-left: auto;
  border: 0;
  border-radius: 10px;
  background: #ffffff;
  color: var(--brand-primary, #733E87);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 18px;
  cursor: pointer;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
}

.sidebar-user__qr:hover {
  background: var(--brand-primary, #733E87);
  color: #ffffff;
}

.sidebar-user__qr:focus-visible {
  outline: 2px solid var(--brand-primary, #733E87);
  outline-offset: 2px;
}

.sidebar-user--collapsed .sidebar-user__qr {
  display: none;
}

.sidebar-user__meta {
  display: flex;
  flex-direction: column;
  min-width: 0;
  line-height: 1.2;
}

.sidebar-user__label {
  font-size: 11px;
  color: #94a3b8;
}

.sidebar-user__name {
  font-size: 13px;
  font-weight: 700;
  color: #171717;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

aside.sidebar .sidebar-menu > li > a.active,
aside.sidebar .sidebar-menu .nav-link.active-page > a {
  position: relative;
  background: var(--gradient-primary) !important;
  color: #ffffff !important;
  border-radius: 12px;
}

aside.sidebar .sidebar-menu > li > a.active span,
aside.sidebar .sidebar-menu .nav-link.active-page > a span {
  color: #ffffff !important;
  font-weight: 600;
}

aside.sidebar .sidebar-menu > li > a.active::before,
aside.sidebar .sidebar-menu .nav-link.active-page > a::before {
  content: none;
}
.sidebar-menu li a {
    padding: 0.28rem 0.4rem !important;
    min-height: 34px;
    box-sizing: border-box;
    align-items: center;
    margin-bottom: 1px;
}
.sidebar-menu > li > a span {
  font-size: 0.8125rem;
  line-height: 1.25;
  font-weight: 500;
}
.sidebar-submenu li a span,
.sidebar-submenu .menu-label {
  font-size: 0.75rem;
  line-height: 1.25;
  font-weight: 500;
}
.sidebar:not(.active) .sidebar-submenu {
  padding-inline-start: 14px;
}
@media (max-width: 991px) {
  .sidebar.sidebar-open:not(.sidebar--mobile-drawer) {
    background: #ffffff !important;
    backdrop-filter: none !important;
    -webkit-backdrop-filter: none !important;
    z-index: 100 !important;
  }
}

@media (max-width: 768px) {
  .sidebar {
    z-index: 12050 !important;
    background: #ffffff !important;
    backdrop-filter: none !important;
    -webkit-backdrop-filter: none !important;
    pointer-events: auto !important;
    touch-action: auto !important;
  }

  .sidebar .sidebar-menu li a,
  .sidebar .sidebar-nav-link {
    pointer-events: auto !important;
    cursor: pointer;
  }

  .mobile-dock-inline-submenu {
    position: absolute;
    bottom: calc(100% + 8px);
    left: 50%;
    transform: translateX(-50%);
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 0;
    background: transparent;
    border: none;
    box-shadow: none;
    z-index: 1205;
    white-space: nowrap;
  }

  .mobile-dock-inline-submenu__item {
    text-decoration: none;
    color: #ffffff;
    font-size: 9px;
    font-weight: 600;
    line-height: 1;
    padding: 0;
    background: transparent;
    border: none;
  }

  .mobile-dock-inline-submenu__item.is-active {
    color: #f5b749;
    text-decoration: underline;
    text-underline-offset: 2px;
  }

  .mobile-dock-sheet-overlay {
    position: fixed;
    inset: 0;
    z-index: 10100;
    background: rgba(15, 23, 42, 0.42);
    display: flex;
    align-items: flex-end;
    justify-content: center;
    padding-bottom: calc(68px + env(safe-area-inset-bottom, 0px));
    box-sizing: border-box;
  }

  .mobile-dock-sheet {
    width: 100%;
    background: #fff;
    border-radius: 20px 20px 0 0;
    padding: 8px 12px calc(10px + env(safe-area-inset-bottom, 0px));
    box-shadow: 0 -8px 30px rgba(15, 23, 42, 0.18);
    max-height: min(44vh, 360px);
    overflow: auto;
    position: relative;
    z-index: 10101;
  }


  .mobile-dock-sheet__head {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    margin-bottom: 4px;
  }

  .mobile-dock-sheet__close {
    width: 28px;
    height: 28px;
    border: none;
    border-radius: 50%;
    background: #f1f5f9;
    color: #475569;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    z-index: 2202;
  }

  .mobile-dock-sheet__list {
    display: flex;
    flex-direction: column;
    gap: 6px;
  }

  .mobile-dock-sheet__list--inline-two {
    flex-direction: row;
    gap: 8px;
  }


  .mobile-dock-sheet__item {
    text-decoration: none;
    color: #0f172a;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 7px 10px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    font-size: 11px;
    font-weight: 600;
  }

  .mobile-dock-sheet__item-icon {
    flex-shrink: 0;
    font-size: 15px;
    color: #5b3d8f;
  }

  .mobile-dock-sheet__list--inline-two .mobile-dock-sheet__item {
    flex: 1 1 0;
    justify-content: center;
    text-align: center;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }


  .mobile-dock-sheet__item.is-active {
    border-color: #f59e0b;
    box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.22);
  }

  .mobile-dock-sheet__count {
    min-width: 22px;
    text-align: center;
    font-size: 9px;
    font-weight: 700;
    background: #fff;
    border: 1px solid #dbe1ea;
    border-radius: 999px;
    padding: 2px 6px;
    color: #334155;
  }

  .mobile-dock-sheet__heading {
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: #64748b;
    padding: 8px 4px 2px;
  }
}
@media (min-width: 1200px) {
  .sidebar.active:hover {
    inset-inline-start: 0;
  }
}

/* Menu icon: white on dark header */
.sidebar-toggle-wrap {
  position: relative;
  display: flex;
  align-items: center;
  width: 100%;
}

.sidebar-toggle {
  display: flex;
  flex-direction: row;
  flex-wrap: nowrap;
  align-items: center;
  justify-content: center;
  width: 100%;
  min-width: 0;
  height: 40px;
  min-height: 40px;
  max-height: 40px;
  padding: 0.35rem 0.4rem;
  box-sizing: border-box;
  background: transparent;
  border: none;
  cursor: pointer;
  flex-shrink: 0;
  gap: 8px;
  line-height: 1;
  transform: none !important;
}
.sidebar-toggle-with-label {
  justify-content: flex-start;
}
/* Same place, same style as menu items but smaller and not bold */
.sidebar-toggle-label {
  font-family: inherit;
  font-size: 0.8125rem;
  font-weight: 700;
  color: #1a1528;
  white-space: nowrap;
  line-height: 1.25;
}
.sidebar-menu-icon {
  font-size: 1.25rem;
  color: #4b4568 !important;
  width: 1.25rem;
  height: 1.25rem;
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  line-height: 1;
}
.sidebar-toggle:hover .sidebar-menu-icon {
  color: var(--color-primary) !important;
}
[data-theme="dark"] .sidebar-menu-icon {
  color: #4b4568 !important;
}
[data-theme="dark"] .sidebar-toggle:hover .sidebar-menu-icon {
  color: var(--color-primary) !important;
}
/* Ensure Iconify icon inherits color (SVG fill) */
.sidebar-menu-icon :deep(svg),
.sidebar-menu-icon :deep(path) {
  fill: currentColor;
}

.sidebar-menu .dropdown.active-parent > a {
  background: transparent;
  border: 1px solid transparent;
  box-shadow: none;
  border-radius: 10px;
  color: #4b4568;
}

.sidebar-menu .nav-link.active-page a {
  background: transparent;
  border: 1px solid transparent;
  border-radius: 8px;
  box-shadow: none;
}

.sidebar-menu .dropdown.active-parent .menu-icon,
.sidebar-menu .nav-link.active-page .menu-icon {
  color: #6b7280;
}

.sidebar-menu li a.active {
  background: transparent;
  border: 1px solid transparent;
  box-shadow: none;
  border-radius: 10px;
  padding: 8px 10px;
}



.menu-label {
  flex: 1;
}

.menu-count {
  background: #ffff;
  color: rgb(95, 95, 95);
  border-radius: 10px;
  padding: 1px 6px;
  font-size: 0.6875rem;
  font-weight: 600;
  min-width: 20px;
  text-align: center;
  margin-left: auto;
}

.menu-count.loading {
  background: #e5e7eb;
  color: #6b7280;
}

.sidebar-submenu .menu-count {
  /* background: #6b7280; */
  font-size: 0.7rem;
  padding: 1px 6px;
}

/* Menu links: dark text on light sidebar */
.sidebar-menu li a,
.sidebar-submenu li a {
  display: flex;
  flex-direction: row;
  flex-wrap: nowrap;
  align-items: center;
  gap: 8px;
  width: 100%;
  padding: 8px 10px;
  margin-bottom: 2px;
  border-radius: 10px;
  color: #4b4568;
  transition: background 0.15s ease, color 0.15s ease;
}
.sidebar-menu li a:hover,
.sidebar-submenu li a:hover {
  color: #4b4568;
  background: rgba(15, 9, 57, 0.04);
}
.sidebar-menu li a.active,
.sidebar-menu li a.sidebar-nav-link.active {
  background: var(--gradient-primary);
  border: 1px solid transparent;
  box-shadow: none;
  border-radius: 12px;
  padding: 8px 10px;
  color: #ffffff;
}

/* Main dashboard: only Dashboard may appear active in the sidebar */
.sidebar--dashboard-home .sidebar-menu > li > a.sidebar-nav-link.active:not(.sidebar-nav-link--dashboard),
.sidebar--dashboard-home .sidebar-menu .dropdown.active-parent > a,
.sidebar--dashboard-home .sidebar-menu .nav-link.active-page a {
  background: transparent !important;
  border-color: transparent !important;
  box-shadow: none !important;
  color: #4b4568 !important;
}

.sidebar--dashboard-home {
  background: #ffffff !important;
  backdrop-filter: none !important;
  -webkit-backdrop-filter: none !important;
  border-color: rgba(232, 234, 239, 0.8) !important;
}

.sidebar--dashboard-home.active:hover {
  background: rgba(255, 255, 255, 0.88) !important;
}

.sidebar--dashboard-home .sidebar-header {
  padding: 0.25rem 0;
  min-height: 40px;
  border-bottom: 1px solid #eef0f4;
}

.sidebar--dashboard-home .sidebar-toggle,
.sidebar--dashboard-home .sidebar-menu-icon,
.sidebar--dashboard-home .sidebar-toggle-label,
.sidebar--dashboard-home .sidebar-menu li a,
.sidebar--dashboard-home .sidebar-submenu li a,
.sidebar--dashboard-home .menu-icon {
  color: #171717 !important;
}

.sidebar--dashboard-home .sidebar-menu li a:hover {
  background: #ffffff !important;
  color: #171717 !important;
}

.sidebar--dashboard-home .sidebar-menu li a:hover span,
.sidebar--dashboard-home .sidebar-submenu li a:hover span,
.sidebar--dashboard-home .sidebar-menu li a:hover .menu-icon,
.sidebar--dashboard-home .sidebar-submenu li a:hover .menu-icon,
.sidebar--dashboard-home .sidebar-menu li a:hover iconify-icon,
.sidebar--dashboard-home .sidebar-submenu li a:hover iconify-icon {
  color: #171717 !important;
  opacity: 1 !important;
  visibility: visible !important;
}

.sidebar--dashboard-home .sidebar-menu li a {
  padding: 0.35rem 0.4rem !important;
  margin-bottom: 1px;
  border-radius: 10px;
  min-height: 40px;
}

.sidebar--dashboard-home .sidebar-menu > li > a.sidebar-nav-link--dashboard.active {
  background: var(--gradient-primary) !important;
  border: 1px solid transparent !important;
  box-shadow: none !important;
  color: #ffffff !important;
  border-radius: 12px !important;
}

.sidebar--dashboard-home .sidebar-menu li a span,
.sidebar--dashboard-home .sidebar-submenu li a span {
  font-size: 0.875rem;
  line-height: 1.25;
  color: #171717 !important;
}

.sidebar--dashboard-home .sidebar-menu li a.active span,
.sidebar--dashboard-home .sidebar-menu .nav-link.active-page > a span {
  color: #ffffff !important;
  font-weight: 600;
}

.sidebar--dashboard-home .menu-icon,
.sidebar--dashboard-home .imgicon {
  width: 18px;
  height: 18px;
}

.sidebar--dashboard-home .imgicon {
  filter: brightness(0) saturate(100%);
  opacity: 1;
}

.sidebar--dashboard-home .sidebar-menu li a.active .imgicon {
  filter: brightness(0) invert(1) !important;
  opacity: 1;
}

.sidebar--dashboard-home .sidebar-menu li a:hover .imgicon,
.sidebar--dashboard-home .sidebar-submenu li a:hover .imgicon {
  filter: brightness(0) saturate(100%) !important;
  opacity: 1;
}

.sidebar--dashboard-home .sidebar-menu li a.active:hover .menu-icon,
.sidebar--dashboard-home .sidebar-menu li a.sidebar-nav-link.active:hover .menu-icon,
.sidebar--dashboard-home .sidebar-menu .nav-link.active-page > a:hover .menu-icon {
  color: #ffffff !important;
}

.sidebar--dashboard-home .sidebar-menu li a.active:hover .imgicon,
.sidebar--dashboard-home .sidebar-menu .nav-link.active-page > a:hover .imgicon {
  filter: brightness(0) invert(1) !important;
  opacity: 1;
}

/* Keep CRM submenu visible when user opens it from dashboard */
.sidebar--dashboard-home .sidebar-menu li.dropdown.open > .sidebar-submenu--crm,
.sidebar--dashboard-home .sidebar-menu li.dropdown.dropdown-open > .sidebar-submenu--crm {
  display: block !important;
  visibility: visible !important;
}

.sidebar-submenu--calculator {
  padding-top: 4px;
}

.sidebar-nav-link--calculator {
  align-items: center !important;
}

/* Keep Calculator submenu visible when user opens it from dashboard */
.sidebar--dashboard-home .sidebar-menu li.dropdown.open > .sidebar-submenu--calculator,
.sidebar--dashboard-home .sidebar-menu li.dropdown.dropdown-open > .sidebar-submenu--calculator {
  display: block !important;
  visibility: visible !important;
}

/* Keep Settings submenu visible when user opens it from dashboard */
.sidebar--dashboard-home .sidebar-menu li.dropdown.open > .sidebar-submenu--grouped,
.sidebar--dashboard-home .sidebar-menu li.sidebar-menu__settings.open > .sidebar-submenu--grouped {
  display: block !important;
  visibility: visible !important;
}

.sidebar-submenu--crm {
  padding-top: 4px;
  display: block;
  overflow: visible;
}

.sidebar-menu li.dropdown > a {
  cursor: pointer;
  user-select: none;
}

.sidebar-submenu__nested > a {
  padding-left: 0.35rem !important;
}

.sidebar-submenu--nested {
  margin-left: 0 !important;
  padding-left: 0 !important;
  border-left: none !important;
}

.dropdown-arrow--nested {
  margin-left: auto;
}


/* Icons and dropdown arrow visible on light sidebar */
.sidebar-menu .nav-link.active-page a,
.sidebar-submenu .nav-link.active-page a {
  background: transparent;
  filter: none;
  border-radius: 10px;
  color: #4b4568;
  box-shadow: none;
  border: 1px solid transparent;
}
.sidebar .menu-icon {
  color: #6b7280 !important;
  font-size: 1.125rem !important;
  width: 1.125rem;
  height: 1.125rem;
  flex-shrink: 0;
}
.sidebar .imgicon {
  opacity: 0.9;
  width: 1.25rem;
  height: auto;
  flex-shrink: 0;
  filter: brightness(0) saturate(100%) invert(28%) sepia(8%) saturate(900%) hue-rotate(210deg) brightness(95%);
}
.sidebar .dropdown-arrow {
  border-left-color: #9ca3af;
}

.nav-link a {
  display: flex;
  align-items: center;
  gap: 5px;
  width: 100%;
}

.sidebar-logo
{
  justify-content: space-between;
  border:none;
}
.sidebar-menu li a .menu-icon{
    margin-inline-end: 0rem !important;
}

.sidebar-menu__settings {
  margin-top: auto;
}

.sidebar-submenu--grouped {
  padding-top: 2px;
}

.sidebar-submenu__heading {
  list-style: none;
  padding: 8px 12px 4px;
  margin: 0;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: #9ca3af;
  pointer-events: none;
}

.sidebar-submenu__heading--with-icon {
  display: flex;
  align-items: center;
  gap: 8px;
  text-transform: none;
  letter-spacing: 0;
  font-size: 11px;
  font-weight: 600;
  color: #6b7280;
}

.sidebar-submenu__heading--with-icon .imgicon {
  width: 1rem;
  height: 1rem;
  object-fit: contain;
}

.sidebar-submenu__heading:first-child {
  padding-top: 4px;
}

.submenu-icon {
  font-size: 1rem;
  margin-inline-end: 6px;
  flex-shrink: 0;
}

.sidebar-item-all-chats a,
.sidebar-item-all-chats a span {
  font-size: 0.8rem !important;
  color: #4b4568 !important;
}
.sidebar-item-all-chats .menu-icon {
  font-size: 1rem !important;
}

.mobile-nav-overlay {
  position: fixed;
  inset: 0;
  z-index: 2350;
  background: rgba(11, 7, 54, 0.48);
  backdrop-filter: blur(4px);
  -webkit-backdrop-filter: blur(4px);
}

@media (max-width: 768px) {
  .mobile-dock-sheet {
    max-height: min(72vh, 520px);
  }

  .mobile-dock-sheet__close {
    min-width: 44px;
    min-height: 44px;
  }

  .mobile-dock-accordion {
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    overflow: hidden;
    background: #fff;
  }

  .mobile-dock-accordion__trigger {
    width: 100%;
    min-height: 44px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 10px 12px;
    border: none;
    background: #f8fafc;
    color: #0b0736;
    font-size: 12px;
    font-weight: 700;
    text-align: left;
    cursor: pointer;
  }

  .mobile-dock-accordion__icon {
    width: 18px;
    height: 18px;
    object-fit: contain;
    flex-shrink: 0;
  }

  .mobile-dock-accordion__chevron {
    transition: transform 0.2s ease;
    flex-shrink: 0;
  }

  .mobile-dock-accordion__chevron.is-open {
    transform: rotate(180deg);
  }

  .mobile-dock-accordion__panel {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 6px 8px 8px;
    max-height: 40vh;
    overflow-y: auto;
    -webkit-overflow-scrolling: touch;
  }

  .mobile-dock-sheet__item {
    min-height: 44px;
    padding: 10px 12px;
    font-size: 12px;
  }
}

.dropdown-arrow--crm {
  transition: transform 180ms cubic-bezier(0.2, 0.7, 0.2, 1);
}

.dropdown-arrow--crm.rotated {
  transform: rotate(90deg);
}

.sidebar-menu > li.dropdown.open > .sidebar-submenu--crm {
  animation: crm-submenu-in 180ms cubic-bezier(0.2, 0.7, 0.2, 1);
}

@keyframes crm-submenu-in {
  from {
    opacity: 0;
    transform: translateY(-4px);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

@media (hover: hover) and (pointer: fine) {
  a.sidebar-nav-link--leads {
    transition: background 160ms ease, transform 120ms ease;
  }

  a.sidebar-nav-link--leads:hover {
    background: rgba(1, 6, 45, 0.05);
  }
}

a.sidebar-nav-link--leads:active {
  transform: scale(0.98);
}

@media (min-width: 769px) {
  .sidebar-submenu--crm > .nav-link.active-page > a.sidebar-nav-link--leads {
    background: rgba(1, 6, 45, 0.05) !important;
    box-shadow: inset 3px 0 0 #FAA300 !important;
    border-radius: 10px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .dropdown-arrow--crm,
  .sidebar-menu > li.dropdown.open > .sidebar-submenu--crm,
  a.sidebar-nav-link--leads {
    animation: none;
    transition: none;
    transform: none;
  }
}

</style>
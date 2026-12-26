<!-- Farmer Index Page -->
<template>
  <div class="fd-page">
    <header class="fd-header">
      <h1>{{ title }}</h1>
      
      <!-- Role Selection Modal for users without a profile or with 'user' role -->
      <Template v-if="showSelectRoleModal">
        <div class="modal-overlay" @click="closeSelectRoleModal">
          <div class="modal-content">
            <h2>Select Your Role</h2>
            <p v-if="!hasProfile">Please complete your profile first.</p>
            <p v-else>Please select your role to continue.</p>
            
            <div class="role-options">
              <button
                v-for="role in roles"
                :key="role.slug"
                class="role-btn"
                @click="selectRole(role)"
                :class="{ 'active': currentRole === role.slug }">
                {{ role.name }}
              </button>
            </div>
            
            <button class="close-btn" @click="closeSelectRoleModal">Close</button>
          </div>
        </div>
      </Template>
    </header>

    <!-- KPI Stats Cards -->
    <section class="kpi-stats">
      <div class="kpi-grid">
        <div class="kpi-card">
          <div class="kpi-value">{{ farmKpis.farm_count }}</div>
          <div class="kpi-label">Total Farms</div>
        </div>
        
        <div class="kpi-card">
          <div class="kpi-value">{{ farmKpis.pending_farm_count }}</div>
          <div class="kpi-label">Pending Farms</div>
        </div>
        
        <div class="kpi-card">
          <div class="kpi-value">{{ farmKpis.cultivated_area_ha }} ha</div>
          <div class="kpi-label">Cultivated Area</div>
        </div>
        
        <div class="kpi-card">
          <div class="kpi-value">{{ farmKpis.available_collection_count }}</div>
          <div class="kpi-label">Available Collections</div>
        </div>
        
        <div class="kpi-card">
          <div class="kpi-value">{{ farmKpis.available_quantity_kg }} kg</div>
          <div class="kpi-label">Available Quantity</div>
        </div>
        
        <div class="kpi-card">
          <div class="kpi-value">{{ farmKpis.portfolio_value }} $</div>
          <div class="kpi-label">Portfolio Value</div>
        </div>
        
        <div v-if="farmKpis.avg_price_per_kg !== null" class="kpi-card">
          <div class="kpi-value">{{ farmKpis.avg_price_per_kg }} $/kg</div>
          <div class="kpi-label">Avg Price per kg</div>
        </div>
        
        <div v-else class="kpi-card">
          <div class="kpi-value">—</div>
          <div class="kpi-label">Avg Price per kg</div>
        </div>
      </div>
    </section>

    <!-- My Farms Section -->
    <section class="farms-section">
      <h2>My Farms {{ myFarms.meta.from }}-{{ myFarms.meta.to }} of {{ myFarms.meta.total }}</h2>
      
      <div class="farms-table">
        <table>
          <thead>
            <tr>
              <th>Farm Name</th>
              <th>Farm Code</th>
              <th>Status</th>
              <th>Total Area (ha)</th>
              <th>Coffee Area (ha)</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="farm in myFarms.data" :key="farm.id">
              <td>{{ farm.name }}</td>
              <td>{{ farm.farm_code }}</td>
              <td>
                <span 
                  :class="[farm.status === 'pending' ? 'status-pending' : 'status-active']">
                  {{ farm.status }}
                </span>
              </td>
              <td>{{ farm.total_area }}</td>
              <td>{{ farm.coffee_area }}</td>
              <td>
                <button class="btn-view">View</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      
      <!-- Pagination -->
      <div class="pagination">
        <button 
          v-if="myFarms.meta.current_page > 1"
          @click="goToPage(myFarms.meta.current_page - 1)"
          class="pagination-btn">
          Prev
        </button>
        
        <span class="pagination-info">
          Page {{ myFarms.meta.current_page }} of {{ myFarms.meta.last_page }}
        </span>
        
        <button 
          v-if="myFarms.meta.current_page < myFarms.meta.last_page"
          @click="goToPage(myFarms.meta.current_page + 1)"
          class="pagination-btn">
          Next
        </button>
      </div>
    </section>

    <!-- Traceability Pipeline -->
    <section class="pipeline-section">
      <h2>Traceability Pipeline</h2>
      <p class="pipeline-desc">View the journey of your coffee from farm to market</p>
      
      <div class="pipeline-nodes">
        <div 
          v-for="(node, index) in pipeline.nodes"
          :key="index"
          class="pipeline-node"
          :class="['tone-' + node.tone]">
          <div class="node-step">{{ node.step }}</div>
          <div class="node-value">{{ node.value }}{{ node.value_unit || '' }}</div>
          <div class="node-sub">{{ node.sub }}</div>
          <div class="node-tag">{{ node.tag }}</div>
        </div>
      </div>
      
      <div class="pipeline-escrow">
        <div class="escrow-value">{{ pipeline.escrow.value }}$</div>
        <div class="escrow-sub">{{ pipeline.escrow.sub }}</div>
        <div class="escrow-tag">{{ pipeline.escrow.tag }}</div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'

// Props from Laravel controller
const props = defineProps({
  title: {
    type: String,
    default: 'Farmer Dashboard'
  },
  hasProfile: {
    type: Boolean,
    default: false
  },
  currentRole: {
    type: String,
    default: 'user'
  },
  roles: {
    type: Array,
    default: () => []
  },
  showSelectRoleModal: {
    type: Boolean,
    default: false
  },
  myFarms: {
    type: Object,
    default: () => ({
      data: [],
      meta: {
        current_page: 1,
        last_page: 1,
        per_page: 15,
        total: 0,
        from: 0,
        to: 0
      }
    })
  },
  farmKpis: {
    type: Object,
    default: () => ({
      farm_count: 0,
      pending_farm_count: 0,
      cultivated_area_ha: 0,
      available_collection_count: 0,
      available_quantity_kg: 0,
      portfolio_value: 0,
      avg_price_per_kg: null
    })
  },
  pipeline: {
    type: Object,
    default: () => ({
      nodes: [],
      escrow: {
        value: 0,
        sub: '',
        tag: ''
      }
    })
  }
})

// Close the role selection modal
const closeSelectRoleModal = ref(false)

const selectRole = (role) => {
  // Handle role selection - could redirect or update state
  closeSelectRoleModal.value = true
  // Could emit an event or call a method to handle the selection
}

const goToPage = (pageNumber) => {
  // In a real app, this would navigate to the specified page
  // For now, we just update the meta info locally
  // This would typically trigger a re-fetch from the API
}
</script>

<style scoped>
.fd-page {
  max-width: 1400px;
  margin: 0 auto;
  padding: 2rem;
}

.fd-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 2rem;
  flex-wrap: wrap;
  gap: 1rem;
}

.fd-header h1 {
  font-size: 1.75rem;
  font-weight: 600;
  color: #191c1e;
  margin: 0;
  letter-spacing: -0.02em;
}

.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 1000;
}

.modal-content {
  background: white;
  padding: 2rem;
  border-radius: 8px;
  width: 90%;
  max-width: 400px;
  animation: popIn 0.3s ease-out;
}

@keyframes popIn {
  from { transform: scale(0.8); opacity: 0; }
  to { transform: scale(1); opacity: 1; }
}

.modal-content h2 {
  margin-top: 0;
  margin-bottom: 1.5rem;
  color: #191c1e;
  font-size: 1.25rem;
  font-weight: 600;
  letter-spacing: -0.01em;
}

.modal-content p {
  margin-bottom: 1.5rem;
  color: #64748b;
  font-size: 0.875rem;
}

.role-options {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.role-btn {
  padding: 0.75rem 1rem;
  border: 1px solid #cbd5e1;
  border-radius: 4px;
  background: white;
  color: #1e293b;
  font-size: 0.875rem;
  cursor: pointer;
  transition: all 0.2s;
}

.role-btn:hover {
  border-color: #64748b;
  color: #004532;
}

.role-btn.active {
  border-color: #64748b;
  background: #e2e8f0;
  color: #004532;
}

.close-btn {
  margin-top: 1rem;
  padding: 0.5rem 1rem;
  background: #f8fafc;
  border: 1px solid #bec9c2;
  border-radius: 0.375rem;
  cursor: pointer;
  font-size: 0.875rem;
  color: #64748b;
}

.kpi-stats {
  margin: 2rem 0;
}

.kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
  gap: 1rem;
  margin-top: 1rem;
}

.kpi-card {
  padding: 1rem;
  background: white;
  border-radius: 6px;
  text-align: center;
  border: 1px solid #e2e8f0;
  transition: all 0.2s;
}

.kpi-card:hover {
  border-color: #cbd5e1;
  transform: translateY(-2px);
}

.kpi-value {
  font-size: 2rem;
  font-weight: 700;
  color: #004532;
  margin-bottom: 0.25rem;
}

.kpi-label {
  font-size: 0.75rem;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.farms-section {
  margin: 2rem 0;
}

.farms-section h2 {
  margin-top: 0;
  margin-bottom: 1rem;
  color: #191c1e;
  font-size: 1.25rem;
  font-weight: 600;
  letter-spacing: -0.01em;
}

.farms-table {
  width: 100%;
  border-collapse: collapse;
}

.farms-table th,
.farms-table td {
  padding: 0.75rem;
  border-bottom: 1px solid #e2e8f0;
  text-align: left;
}

.farms-table th {
  background-color: #f8fafc;
  color: #64748b;
  font-size: 0.75rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.farms-table tbody tr {
  transition: background 0.2s;
}

.farms-table tbody tr:hover {
  background-color: #f8fafc;
}

.status-pending {
  color: #f87171;
  font-weight: 500;
}

.status-active {
  color: #34d399;
  font-weight: 500;
}

.pagination {
  display: flex;
  justify-content: flex-end;
  margin-top: 1rem;
  gap: 0.5rem;
}

.pagination-btn {
  padding: 0.5rem 0.75rem;
  background: white;
  border: 1px solid #cbd5e1;
  border-radius: 4px;
  cursor: pointer;
  font-size: 0.875rem;
  transition: all 0.2s;
}

.pagination-btn:hover {
  border-color: #64748b;
  color: #004532;
}

.pagination-info {
  padding: 0rem 0.5rem;
  color: #64748b;
  font-size: 0.875rem;
}

.pipeline-section {
  margin: 2rem 0;
}

.pipeline-section h2 {
  margin-top: 0;
  margin-bottom: 1rem;
  color: #191c1e;
  font-size: 1.25rem;
  font-weight: 600;
  letter-spacing: -0.01em;
}

.pipeline-section .pipeline-desc {
  margin-bottom: 1.5rem;
  color: #64748b;
  font-size: 0.875rem;
}

.pipeline-nodes {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 1rem;
  margin-bottom: 1.5rem;
}

.pipeline-node {
  padding: 1rem;
  background: white;
  border-radius: 6px;
  border: 1px solid #e2e8f0;
  position: relative;
}

.pipeline-node.tone-secondary {
  border-color: #64748b;
}

.pipeline-node.tone-tertiary {
  border-color: #8b5cf6;
}

.node-step {
  font-size: 0.75rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: #64748b;
  margin-bottom: 0.5rem;
}

.node-value {
  font-size: 1.25rem;
  font-weight: 600;
  color: #191c1e;
  margin-bottom: 0.25rem;
}

.node-sub {
  font-size: 0.75rem;
  color: #64748b;
  margin-bottom: 0.25rem;
}

.node-tag {
  position: absolute;
  top: 1rem;
  right: 1rem;
  background: #f1f5f9;
  padding: 0.25rem 0.5rem;
  border-radius: 4px;
  font-size: 0.67rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.pipeline-escrow {
  display: flex;
  gap: 1rem;
  padding-top: 1rem;
  border-top: 1px solid #e2e8f0;
}

.escrow-value {
  font-size: 1.25rem;
  font-weight: 600;
  color: #3b82f6;
}

.escrow-sub {
  font-size: 0.75rem;
  color: #64748b;
}

.escrow-tag {
  background: #f1f5f9;
  padding: 0.25rem 0.5rem;
  border-radius: 4px;
  font-size: 0.67rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}
</style>
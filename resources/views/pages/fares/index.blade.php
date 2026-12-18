@extends('layouts.main')
@section('title', 'Fares')
@section('content')
<style>
    .rate-row { margin-bottom: 0.75rem !important; background: #f6f4f4; padding: 14px;}
    .rate-row .rate-badge { min-width: 65px; height: 36px !important; place-content: center !important; }
    .rate-row .rate-input-group { width: 200px; }
    .rate-row .rate-separator { margin-left: 0.5rem; margin-right: 0.5rem; font-size: 16px; font-weight: bold; }
    .rate-row .remove-row { margin-left: 1rem; }
    .rate-row .form-control { height: calc(1.5em + 0.75rem + 2px); }
    #deleteRatesBtn {margin-left: 10px !important;}
    @media (max-width: 576px) {
        .card-body { padding: 1rem !important; }
        .rate-row { flex-wrap: wrap; gap: .5rem; }
        .rate-row .rate-badge { width: 100%; height: 32px !important; }
        .rate-row .rate-input-group { width: 100%; }
        .rate-row .rate-separator { display: none; }
        .remove-row { margin-left: 0; }
    }
    .input-group-text {
        line-height: 0.5 !important;
    }
    .btn i {
        margin-right: 0px !important;
    }
</style>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between  p-3">
                    <h4 class="mb-0 text-primary">Add/Edit Vehicle Rate</h4>
                </div>
                <div class="card-body p-4">
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Select Vehicle</label>
                            <select class="form-select form-select-lg" id="vehicleSelect">
                                @foreach($vehicles as $v)
                                    <option value="{{ $v->id }}">{{ $v->vehicle_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <ul class="nav nav-tabs nav-tabs-bordered" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#distanceRates" type="button" role="tab" aria-selected="true">Distance Based Rates</button>
                        </li>
                    </ul>

                    <div class="tab-content pt-3">
                        <div class="tab-pane fade show active" id="distanceRates" role="tabpanel">
                            
                            <div class="card shadow-sm mb-4 bg-light">
                                <div class="card-body">
                                    <h5 class="card-title text-dark">Base Trip Settings</h5>
                                    <div class="row g-3 align-items-end">
                                        <div class="col-md-3">
                                            <label class="form-label">Base Rate ($)</label>
                                            <input type="number" class="form-control" id="baseRate" step="0.01" placeholder="80" value="80">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Gratuity (%)</label>
                                            <input type="number" class="form-control" id="gratuity" step="0.01" placeholder="20" value="20">
                                        </div>
                                        <div class="col-md-2 d-grid">
                                            <button class="btn btn-primary" id="addBaseBtn" type="button" disabled>Update Base</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-4">
                                <div class="col-lg-7">
                                    <div class="card h-100 shadow-sm border-info">
                                        <div class="card-body">
                                            <h5 class="card-title text-primary"><i class="fas fa-road me-2"></i> Distance Rate Configuration</h5>
                                            <p class="text-muted small">Define tiered pricing based on distance (miles).</p>
                                            <div id="distanceRateList" class="mb-3"></div>
                                            <button class="btn btn-primary" id="addDistanceRow" type="button"><i class="fas fa-plus me-1"></i> Add Distance Tier</button>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-lg-5">
                                    <div class="card h-100 shadow-sm border-warning">
                                        <div class="card-body">
                                            <h5 class="card-title text-primary"><i class="fas fa-clock me-2"></i> Stop Rate Configuration</h5>
                                            <p class="text-muted small">Define pricing for waiting time (per minute).</p>
                                            <div id="stopRateList" class="mb-3"></div>
                                            <button class="btn btn-primary" id="addStopRow" type="button"><i class="fas fa-plus me-1"></i> Add Stop Tier</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="hourRates" role="tabpanel">
                            <div class="card shadow-sm mb-4 bg-light">
                                <div class="card-body">
                                    <h5 class="card-title text-dark">Hourly Trip Settings</h5>
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label">Base Hourly Rate ($)</label>
                                            <input type="number" class="form-control" id="hourlyBase" step="0.01" placeholder="80">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Gratuity (%)</label>
                                            <input type="number" class="form-control" id="hourlyGratuity" step="0.01" placeholder="20">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-top d-flex gap-2">
                        <button id="saveRatesBtn" class="btn btn-success btn-lg shadow-sm" type="button"><i class="fas fa-save"></i> Save All Rates</button>
                        <button id="deleteRatesBtn" class="btn btn-outline-danger btn-lg shadow-sm ms-auto" type="button"><i class="fas fa-trash"></i> Delete Rates</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('script')
<script src="{{ asset('plugins/sweetalert/dist/sweetalert.min.js') }}"></script>
<script>
  document.addEventListener('DOMContentLoaded', () => {
    const distanceRateList = document.getElementById('distanceRateList');
    const stopRateList = document.getElementById('stopRateList');
    const addDistanceRowBtn = document.getElementById('addDistanceRow');
    const addStopRowBtn = document.getElementById('addStopRow');
    const vehicleSelect = document.getElementById('vehicleSelect');
    const saveRatesBtn = document.getElementById('saveRatesBtn');
    const deleteRatesBtn = document.getElementById('deleteRatesBtn');
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    let currentRateId = null;
    let requestPending = false;

    function makeDistanceRow({ type = 'Next', miles = 1, rate = 0, isRemaining = false, _id = null } = {}) {
      const row = document.createElement('div');
      row.className = 'd-flex  rate-row'; 
      if (_id) row.dataset.id = _id;
      const badgeClass = type === 'First' ? 'bg-primary mr-2' : 'bg-secondary mr-2';
      const milesValue = isRemaining ? 'remaining' : miles;

      row.innerHTML = `
        <span class="badge ${badgeClass} text-white fw-bold me-2 rate-badge">${type}</span>
        
        <div class="input-group rate-input-group">
            ${isRemaining ? `<input type="text" class="form-control text-center mr-2" value="${milesValue}" disabled>` : `<input type="number" class="form-control text-center mr-2" value="${milesValue}" min="0" step="1">`}
            <span class="input-group-text">miles</span>
        </div>
        
        <span class="text-muted rate-separator">@</span>
        
        <div class="input-group rate-input-group">
            <input type="number" class="form-control text-end mr-2" step="0.01" value="${rate}">
            <span class="input-group-text">per mile</span>
        </div>
        
        <button type="button" class="btn btn-outline-danger remove-row"><i class="fas fa-trash-alt"></i></button>
      `;
      return row;
    }

    function makeStopRow({ type = 'Next', mins = 1, rate = 0, isRemaining = false, _id = null } = {}) {
      const row = document.createElement('div');
      row.className = 'd-flex  rate-row'; 
      if (_id) row.dataset.id = _id;
      const badgeClass = type === 'First' ? 'bg-primary mr-2' : 'bg-secondary mr-2';
      const minsValue = isRemaining ? 'remaining' : mins;

      row.innerHTML = `
        <span class="badge ${badgeClass} text-white fw-bold me-2 rate-badge">${type}</span>
        
        <div class="input-group rate-input-group">
            ${isRemaining ? `<input type="text" class="form-control text-center mr-2" value="${minsValue}" disabled>` : `<input type="number" class="form-control text-center mr-2" value="${minsValue}" min="0" step="1">`}
            <span class="input-group-text">min</span>
        </div>

        <span class="text-muted rate-separator">@</span>
        
        <div class="input-group rate-input-group">
            <input type="number" class="form-control text-end mr-2" step="0.01" value="${rate}">
            <span class="input-group-text">per mins</span>
        </div>
        
        <button type="button" class="btn btn-outline-danger remove-row"><i class="fas fa-trash-alt"></i></button>
      `;
      return row;
    }
    
    function hexId() {
        const chars = 'abcdef0123456789';
        let s = '';
        for (let i = 0; i < 24; i++) s += chars[Math.floor(Math.random() * chars.length)];
        return s;
    }

    function populateDistanceRates(items = []) {
        distanceRateList.innerHTML = '';
        if (!items.length) {
            distanceRateList.appendChild(makeDistanceRow({ type: 'First', miles: 1, rate: 80 }));
            distanceRateList.appendChild(makeDistanceRow({ type: 'Next', miles: 14, rate: 0 }));
            distanceRateList.appendChild(makeDistanceRow({ type: 'Next', miles: 'remaining', rate: 2.5, isRemaining: true }));
            return;
        }
        items.forEach((item, idx) => {
            const isRem = String(item.distance) === 'remaining';
            const miles = isRem ? 'remaining' : item.distance;
            const type = idx === 0 ? 'First' : 'Next';
            distanceRateList.appendChild(makeDistanceRow({ type, miles, rate: item.rate, isRemaining: isRem, _id: item._id }));
        });
        const last = items[items.length - 1];
        if (!last || String(last.distance) !== 'remaining') {
            distanceRateList.appendChild(makeDistanceRow({ type: 'Next', miles: 'remaining', rate: 0, isRemaining: true, _id: hexId() }));
        }
    }

    function populateStopRates(items = []) {
        stopRateList.innerHTML = '';
        if (!items.length) {
            stopRateList.appendChild(makeStopRow({ type: 'First', mins: 1, rate: 20 }));
            stopRateList.appendChild(makeStopRow({ type: 'Next', mins: 14, rate: 0 }));
            stopRateList.appendChild(makeStopRow({ type: 'Next', mins: 'remaining', rate: 1, isRemaining: true }));
            return;
        }
        items.forEach((item, idx) => {
            const isRem = String(item.time) === 'remaining';
            const mins = isRem ? 'remaining' : item.time;
            const type = idx === 0 ? 'First' : 'Next';
            stopRateList.appendChild(makeStopRow({ type, mins, rate: item.rate, isRemaining: isRem, _id: item._id }));
        });
        const last = items[items.length - 1];
        if (!last || String(last.time) !== 'remaining') {
            stopRateList.appendChild(makeStopRow({ type: 'Next', mins: 'remaining', rate: 0, isRemaining: true, _id: hexId() }));
        }
    }

    function fetchRates(vehicleId) {
        currentRateId = null;
        fetch(`/rate-vehicles/vehicle/${vehicleId}`, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(res => {
                const d = res.data || {};
                currentRateId = res.exists ? res.id : null;
                document.getElementById('baseRate').value = d.base_rate ?? 0;
                document.getElementById('gratuity').value = d.gratuity ?? 0;
                populateDistanceRates(d.distance_rates || []);
                populateStopRates(d.waiting_time_rates || []);
            })
            .catch(() => {
                populateDistanceRates([]);
                populateStopRates([]);
            });
    }

    function collectDistanceRates() {
        const rows = distanceRateList.querySelectorAll('.rate-row');
        const items = [];
        rows.forEach((row) => {
            const inputs = row.querySelectorAll('input');
            const milesVal = inputs[0].value;
            const rateVal = parseFloat(inputs[1].value || '0');
            if (!row.querySelector('input[disabled]')) {
                items.push({ distance: String(milesVal), rate: rateVal, _id: row.dataset.id || hexId() });
            } else {
                items.push({ distance: 'remaining', rate: rateVal, _id: row.dataset.id || hexId() });
            }
        });
        return items;
    }

    function collectStopRates() {
        const rows = stopRateList.querySelectorAll('.rate-row');
        const items = [];
        rows.forEach((row) => {
            const inputs = row.querySelectorAll('input');
            const minsVal = inputs[0].value;
            const rateVal = parseFloat(inputs[1].value || '0');
            if (!row.querySelector('input[disabled]')) {
                items.push({ time: String(minsVal), rate: rateVal, _id: row.dataset.id || hexId() });
            } else {
                items.push({ time: 'remaining', rate: rateVal, _id: row.dataset.id || hexId() });
            }
        });
        return items;
    }
    
    fetchRates(vehicleSelect.value);
    vehicleSelect.addEventListener('change', () => fetchRates(vehicleSelect.value));


    addDistanceRowBtn.addEventListener('click', () => {
      const rows = Array.from(distanceRateList.querySelectorAll('.rate-row'));
      const remainingRow = rows.find(r => {
        const i = r.querySelector('input');
        return i && (i.disabled || i.value === 'remaining');
      });
      const newTier = makeDistanceRow({ miles: 1, rate: 10, _id: hexId() });
      if (remainingRow) {
        distanceRateList.insertBefore(newTier, remainingRow);
        distanceRateList.appendChild(remainingRow);
      } else {
        distanceRateList.appendChild(newTier);
        distanceRateList.appendChild(makeDistanceRow({ type: 'Next', miles: 'remaining', rate: 2.2, isRemaining: true, _id: hexId() }));
      }
    });

    addStopRowBtn.addEventListener('click', () => {
      const rows = Array.from(stopRateList.querySelectorAll('.rate-row'));
      const remainingRow = rows.find(r => {
        const i = r.querySelector('input');
        return i && (i.disabled || i.value === 'remaining');
      });
      const newTier = makeStopRow({ mins: 1, rate: 1, _id: hexId() });
      if (remainingRow) {
        stopRateList.insertBefore(newTier, remainingRow);
        stopRateList.appendChild(remainingRow);
      } else {
        stopRateList.appendChild(newTier);
        stopRateList.appendChild(makeStopRow({ type: 'Next', mins: 'remaining', rate: 1, isRemaining: true, _id: hexId() }));
      }
    });

    document.addEventListener('click', (e) => {
      if (e.target.closest('.remove-row')) {
        const row = e.target.closest('.rate-row');
        if (row) row.remove();
      }
    });

    saveRatesBtn.addEventListener('click', () => {
        if (requestPending) return;
        requestPending = true;
        saveRatesBtn.disabled = true;
        const payload = {
            vehicle_id: Number(vehicleSelect.value),
            distance_rates: collectDistanceRates(),
            waiting_time_rates: collectStopRates(),
            gratuity: parseFloat(document.getElementById('gratuity').value || '0'),
            base_rate: parseFloat(document.getElementById('baseRate').value || '0'),
        };
        const url = currentRateId ? `/rate-vehicles/${currentRateId}` : `/rate-vehicles`;
        const method = currentRateId ? 'PUT' : 'POST';
        fetch(url, {
            method,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify(payload),
        })
        .then(r => r.json())
        .then(res => {
            if (res.id) currentRateId = res.id;
            if (window.swal) {
                swal('Success', 'Rates saved successfully', 'success');
            } else {
                alert('Rates saved successfully');
            }
        })
        .catch(() => {
            if (window.swal) {
                swal('Error', 'Failed to save rates', 'error');
            } else {
                alert('Failed to save rates');
            }
        })
        .finally(() => {
            requestPending = false;
            saveRatesBtn.disabled = false;
        });
    });

    deleteRatesBtn.addEventListener('click', () => {
        if (requestPending) return;
        requestPending = true;
        deleteRatesBtn.disabled = true;
        if (!currentRateId) return;
        fetch(`/rate-vehicles/${currentRateId}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(() => {
            currentRateId = null;
            populateDistanceRates([]);
            populateStopRates([]);
            document.getElementById('baseRate').value = 0;
            document.getElementById('gratuity').value = 0;
            if (window.swal) {
                swal('Success', 'Rates deleted successfully', 'success');
            } else {
                alert('Rates deleted successfully');
            }
        })
        .catch(() => {
            if (window.swal) {
                swal('Error', 'Failed to delete rates', 'error');
            } else {
                alert('Failed to delete rates');
            }
        })
        .finally(() => {
            requestPending = false;
            deleteRatesBtn.disabled = false;
        });
    });
  });
</script>
@endpush
@endsection

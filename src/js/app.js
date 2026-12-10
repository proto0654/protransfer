import contentSchema from '../../wordpress/plugins/pt-core/data/content.json' with { type: 'json' }
import {
  buildOverrides,
  buildRoutePrices,
  calculatorSettings,
  priceBreakdown,
  priceBreakdownLegs,
  estimateKm,
  estimateMinutes,
  isCrossRegionRoute,
  isMainlandPoint,
  formatDuration,
  money,
  formatDate,
  plural,
  todayISO,
  defaultPickupTime,
} from './calc.js'

const ORDERS_KEY = 'protransfer_orders'

// карта Яндекса: ключ задаётся в site.map.apiKey (JSON или WP)
const MAP = {
  center: [45.15, 34.4],
  zoom: 8,
}

// объекты карты вне реактивного состояния Alpine
const mapStore = { ymaps: null, map: null, layer: null, promise: null }

export default function app(data) {
  const routeCache = new Map()
  let routeRevision = 0
  const site = data.site
  const copyText = (key) => site.copy?.[key] ?? contentSchema[key]?.default ?? ''
  const points = data.points
  const tariffs = data.tariffs
  const reviews = data.reviews
  const faq = data.faq
  const routesData = data.routes
  const overrides = buildOverrides(routesData.overrides || [])
  const routePrices = buildRoutePrices(routesData.overrides || [])
  const fixedPrices = buildRoutePrices(routesData.overrides || [], 'fixedPrices')
  const calc = calculatorSettings(data.calc)
  // Пересечение Керченского пролива: станции и объезд задаются в «Маршрутах».
  const crossingSettings = routesData.crossing || {}
  const crossing = {
    enabled: crossingSettings.enabled !== false,
    railFrom: crossingSettings.railFrom || '',
    railTo: crossingSettings.railTo || '',
    via: crossingSettings.via || '',
    corridor: Array.isArray(crossingSettings.corridor)
      ? crossingSettings.corridor
        .filter((point) => Number.isFinite(Number(point?.lat)) && Number.isFinite(Number(point?.lon)))
        .map((point, index) => ({ id: String(point.id || `corridor-${index}`), name: String(point.name || ''), lat: Number(point.lat), lon: Number(point.lon) }))
      : [],
    railMinutes: Number.isFinite(Number(crossingSettings.railMinutes)) ? Number(crossingSettings.railMinutes) : 45,
    transferMinutes: Number.isFinite(Number(crossingSettings.transferMinutes)) ? Number(crossingSettings.transferMinutes) : 30,
  }
  const initialRoute = routesData.popular?.[0]
  const initialFrom = points.find((point) => point.id === initialRoute?.from) || points[0]
  const initialTo = points.find((point) => point.id === initialRoute?.to) || points.find((point) => point.id !== initialFrom?.id)

  return {
    site,
    copyText,
    calc,
    points,
    tariffs,
    reviews,
    faq,
    routes: routesData,
    dataSource: data.source || 'json',
    labMode: false,

    fromName: initialFrom?.name || '',
    toName: initialTo?.name || '',
    fromId: initialFrom?.id || '',
    toId: initialTo?.id || '',
    date: todayISO(),
    time: defaultPickupTime(),
    passengers: 2,
    roundTrip: false,
    childSeat: false,
    extraStop: false,
    tariffId: tariffs[0]?.id || '',
    crossing,
    crossingMode: 'bypass',

    name: '',
    phone: '',
    comment: '',
    consent: false,
    company: '',
    submitting: false,
    submitError: '',

    mobileOpen: false,
    scrolled: false,
    showBar: false,
    bookingOpen: false,
    successOpen: false,
    order: null,
    errors: {},
    copied: false,

    listState: {
      from: { open: false, index: -1, query: '' },
      to: { open: false, index: -1, query: '' },
    },

    geo: null,
    routeLoading: false,
    mapFailed: false,

    init() {
      const params = new URLSearchParams(window.location.search)
      const queryFrom = params.get('from')
      const queryTo = params.get('to')
      if (queryFrom && queryTo) {
        const fromPoint = points.find((point) => point.id === queryFrom)
        const toPoint = points.find((point) => point.id === queryTo)
        if (fromPoint) {
          this.fromId = fromPoint.id
          this.fromName = fromPoint.name
        }
        if (toPoint) {
          this.toId = toPoint.id
          this.toName = toPoint.name
        }
      }

      this.onScroll = () => {
        this.scrolled = window.scrollY > 12
        this.showBar = window.scrollY > 720
      }
      window.addEventListener('scroll', this.onScroll, { passive: true })
      if (window.ptCalculatorLab) this.initCalculatorLab()
      this.onScroll()

      this.$watch('fromPoint?.id', () => this.loadRoute())
      this.$watch('toPoint?.id', () => this.loadRoute())
      this.$watch('crossingMode', () => this.loadRoute())

      this.$nextTick(() => {
        this.setupMapLazy()
        this.loadRoute()
      })
    },

    initCalculatorLab() {
      this.labMode = true
      let lastReport
      const report = () => {
        const info = this.routeInfo
        const state = { type: 'pt-calculator-state', from: this.fromPoint?.id || '',
          to: this.toPoint?.id || '', tariff: this.tariffId, roundTrip: this.roundTrip,
          childSeat: this.childSeat, extraStop: this.extraStop, crossing: this.activeCrossingMode,
          km: info?.km ?? null, legs: this.orderAutoLegs(info) }
        const snapshot = JSON.stringify(state)
        if (lastReport === snapshot) return
        lastReport = snapshot
        window.parent.postMessage(state, window.location.origin)
      }
      for (const field of ['fromPoint?.id', 'toPoint?.id', 'tariffId', 'roundTrip', 'childSeat', 'extraStop', 'crossingMode', 'geo']) this.$watch(field, report)
      this.$nextTick(report)
      window.addEventListener('message', (event) => {
        if (event.origin !== window.location.origin || event.source !== window.parent || event.data?.type !== 'pt-calculator-preview') return
        if (!event.data.settings || typeof event.data.settings !== 'object') return
        Object.assign(this.calc, calculatorSettings(event.data.settings))
        report()
      })
    },

    /* ---------- map ---------- */

    setupMapLazy() {
      const element = this.$refs.map
      if (!element) return

      if (typeof IntersectionObserver === 'undefined') {
        this.initMap()
        return
      }

      const observer = new IntersectionObserver(
        (entries) => {
          if (entries.some((entry) => entry.isIntersecting)) {
            observer.disconnect()
            this.initMap()
          }
        },
        { rootMargin: '200px' },
      )
      observer.observe(element)
    },

    async initMap() {
      if (mapStore.map || !this.$refs.map) return

      let ymaps
      try {
        ymaps = await this.loadYmaps()
      } catch (error) {
        this.mapFailed = true
        return
      }

      mapStore.ymaps = ymaps

      // объекты карты держим вне реактивного состояния Alpine: прокси ломает внутренности Яндекса
      mapStore.map = new ymaps.Map(
        this.$refs.map,
        { center: MAP.center, zoom: MAP.zoom, controls: [], type: 'yandex#map' },
        { suppressObsoleteBrowserNotifier: true, suppressMapOpenBlock: true },
      )

      // колесо мыши не должно «съедать» прокрутку страницы — включаем зум по клику
      mapStore.map.behaviors.disable('scrollZoom')
      mapStore.map.events.add('click', () => mapStore.map.behaviors.enable('scrollZoom'))

      mapStore.layer = new ymaps.GeoObjectCollection()
      mapStore.map.geoObjects.add(mapStore.layer)

      this.refreshMap()
    },

    loadYmaps() {
      if (mapStore.promise) return mapStore.promise

      mapStore.promise = new Promise((resolve, reject) => {
        if (window.ymaps && typeof window.ymaps.Map === 'function') {
          window.ymaps.ready(() => resolve(window.ymaps))
          return
        }

        const script = document.createElement('script')
        const key = (this.site.map && this.site.map.apiKey) || ''
        script.src = `https://api-maps.yandex.ru/2.1/?lang=ru_RU${key ? `&apikey=${key}` : ''}`
        script.async = true
        script.onload = () => {
          if (!window.ymaps) {
            reject(new Error('ymaps: api not available'))
            return
          }
          window.ymaps.ready(() => resolve(window.ymaps))
        }
        script.onerror = () => reject(new Error('ymaps: script failed'))
        document.head.appendChild(script)
      })

      return mapStore.promise
    },

    pin(label, color) {
      // label уходит в iconContent (текст на кружке), цвет — в опции пресета
      return {
        properties: { iconContent: label },
        options: { preset: 'islands#circleIcon', iconColor: color },
      }
    },

    refreshMap() {
      if (!mapStore.map || !mapStore.layer) return

      const ymaps = mapStore.ymaps
      const from = this.fromPoint
      const to = this.toPoint
      mapStore.layer.removeAll()

      if (!from || !to || from.id === to.id) {
        mapStore.map.setCenter(MAP.center, MAP.zoom)
        return
      }

      const key = `${from.id}|${to.id}`
      const geo = this.geo && this.geo.key === key ? this.geo : null
      const allCoords = []

      const addAuto = (coords) => {
        if (!Array.isArray(coords) || coords.length < 2) return
        mapStore.layer.add(new ymaps.Polyline(coords, {}, { strokeColor: '#D93B31', strokeWidth: 9, strokeOpacity: 0.45 }))
        mapStore.layer.add(new ymaps.Polyline(coords, {}, { strokeColor: '#0B1422', strokeWidth: 4, strokeOpacity: 0.9 }))
        allCoords.push(...coords)
      }

      const addRail = (coords) => {
        if (!Array.isArray(coords) || coords.length < 2) return
        mapStore.layer.add(new ymaps.Polyline(coords, {}, { strokeColor: '#2F6FED', strokeWidth: 10, strokeOpacity: 0.14 }))
        mapStore.layer.add(new ymaps.Polyline(coords, {}, { strokeColor: '#2F6FED', strokeWidth: 4, strokeOpacity: 0.95, strokeStyle: 'dash' }))
        allCoords.push(...coords)
      }

      if (geo?.mode === 'train' && Array.isArray(geo.legs)) {
        for (const leg of geo.legs) {
          if (leg.type === 'rail') addRail(leg.coords)
          else addAuto(leg.coords)
        }
        const stationFrom = this.railFromPoint
        const stationTo = this.railToPoint
        for (const station of [stationFrom, stationTo]) {
          if (!station) continue
          mapStore.layer.add(new ymaps.Placemark(
            [station.lat, station.lon],
            { iconContent: copyText('ui_map_station'), hintContent: station.name },
            { preset: 'islands#circleIcon', iconColor: '#2F6FED' },
          ))
        }
      } else {
        addAuto(geo?.coords || [[from.lat, from.lon], [to.lat, to.lon]])
        const via = this.crossingViaPoint
        if (geo?.mode === 'bypass' && via) {
          mapStore.layer.add(new ymaps.Placemark(
            [via.lat, via.lon],
            { hintContent: via.name },
            { preset: 'islands#circleDotIcon', iconColor: '#D97706' },
          ))
        }
      }

      const pinFrom = this.pin(copyText('ui_map_from'), '#0B1422')
      const pinTo = this.pin(copyText('ui_map_to'), '#D93B31')
      mapStore.layer.add(
        new ymaps.Placemark([from.lat, from.lon], { ...pinFrom.properties, hintContent: from.name }, pinFrom.options),
      )
      mapStore.layer.add(
        new ymaps.Placemark([to.lat, to.lon], { ...pinTo.properties, hintContent: to.name }, pinTo.options),
      )

      const bounds = allCoords.reduce(
        (acc, coord) => [
          [Math.min(acc[0][0], coord[0]), Math.min(acc[0][1], coord[1])],
          [Math.max(acc[1][0], coord[0]), Math.max(acc[1][1], coord[1])],
        ],
        [
          [90, 180],
          [-90, -180],
        ],
      )

      // checkZoomRange здесь нельзя: он сбрасывает масштаб на обзорный (8) и маршрут «тонет» в центре карты
      mapStore.map.setBounds(bounds, { zoomMargin: 28, duration: 220 })
    },

    /* маршрут: сначала Яндекс (нужен ключ), потом публичный OSRM, иначе расчёт по координатам */

    async routeFromYandex(from, to, via = null) {
      const apiKey = (this.site.map && this.site.map.apiKey) || ''
      if (!mapStore.ymaps || !apiKey) return null

      let timeout
      try {
        const vias = Array.isArray(via) ? via : (via ? [via] : [])
        const waypoints = [[from.lat, from.lon], ...vias.map((point) => [point.lat, point.lon]), [to.lat, to.lon]]
        const route = await Promise.race([
          mapStore.ymaps.route(waypoints, { routingMode: 'auto', mapStateAutoApply: false }),
          new Promise((resolve) => { timeout = setTimeout(() => resolve(null), 8000) }),
        ])
        if (!route) return null
        const active = route.getActiveRoute()
        if (!active) return null

        const coords = []
        const paths = route.getPaths()
        for (let p = 0; p < paths.getLength(); p += 1) {
          const segments = paths.get(p).getSegments()
          for (let i = 0; i < segments.getLength(); i += 1) {
            const piece = segments.get(i).getCoordinates()
            for (let j = 0; j < piece.length; j += 1) coords.push([piece[j][0], piece[j][1]])
          }
        }
        if (coords.length < 2) return null

        return {
          km: Math.max(1, Math.round(active.getLength() / 1000)),
          rawMinutes: active.getTime() / 60,
          coords,
          source: 'yandex',
        }
      } catch (error) {
        return null
      } finally {
        clearTimeout(timeout)
      }
    },

    async routeFromOsrm(from, to, via = null) {
      const controller = new AbortController()
      const timer = setTimeout(() => controller.abort(), 8000)
      try {
        const vias = Array.isArray(via) ? via : (via ? [via] : [])
        const waypoints = [from, ...vias, to]
        const url =
          'https://router.project-osrm.org/route/v1/driving/' +
          waypoints.map((point) => `${point.lon},${point.lat}`).join(';') +
          '?overview=simplified&geometries=geojson'
        const response = await fetch(url, { signal: controller.signal })
        if (!response.ok) throw new Error(`osrm ${response.status}`)
        const data = await response.json()
        const route = data.routes && data.routes[0]
        if (!route) throw new Error('no route')

        return {
          km: Math.max(1, Math.round(route.distance / 1000)),
          rawMinutes: route.duration / 60,
          coords: route.geometry.coordinates.map((coord) => [coord[1], coord[0]]),
          source: 'osrm',
        }
      } catch (error) {
        return null
      } finally {
        clearTimeout(timer)
      }
    },

    estimateRoute(from, to, via = null) {
      if (!from || !to) return null
      const vias = Array.isArray(via) ? via : (via ? [via] : [])
      if (vias.length) {
        const points = [from, ...vias, to]
        let km = 0
        for (let i = 0; i < points.length - 1; i += 1) {
          const legKm = estimateKm(points[i], points[i + 1], overrides, this.calc)
          if (!legKm) return null
          km += legKm
        }
        return {
          km,
          minutes: estimateMinutes(km, this.calc),
          coords: points.map((point) => [point.lat, point.lon]),
          source: 'bypass',
        }
      }
      const km = estimateKm(from, to, overrides, this.calc)
      if (!km) return null
      return {
        km,
        minutes: estimateMinutes(km, this.calc),
        coords: [
          [from.lat, from.lon],
          [to.lat, to.lon],
        ],
        source: overrides[`${from.id}|${to.id}`] != null ? 'override' : 'haversine',
      }
    },

    estimateRouteOrZero(from, to) {
      if (!from || !to) return null
      if (from.id === to.id) {
        return { km: 0, minutes: 0, coords: [[from.lat, from.lon], [from.lat, from.lon]], source: 'zero' }
      }
      return this.estimateRoute(from, to)
    },

    normalizeLeg(route, point) {
      if (!route) {
        return { km: 0, minutes: 0, coords: [[point.lat, point.lon], [point.lat, point.lon]], source: 'zero' }
      }
      const km = Number(route.km) || 0
      const minutes = Number.isFinite(route.rawMinutes)
        ? route.rawMinutes
        : (Number.isFinite(route.minutes) ? route.minutes : estimateMinutes(km, this.calc))
      return { km, minutes, coords: route.coords, source: route.source }
    },

    trainResult(from, to, stationFrom, stationTo, first, second, exact = false) {
      const railMinutes = this.crossing.railMinutes
      const transferMinutes = this.crossing.transferMinutes
      const rawMinutes = first.minutes + second.minutes + railMinutes + transferMinutes
      const km = first.km + second.km
      const step = this.calc.time_round
      return {
        km,
        rawMinutes,
        exact,
        minutes: Math.max(step, Math.round(rawMinutes / step) * step),
        coords: [...first.coords, ...second.coords],
        legs: [
          { type: 'auto', from: from.id, to: stationFrom.id, km: first.km, minutes: first.minutes, coords: first.coords, source: first.source },
          { type: 'rail', from: stationFrom.id, to: stationTo.id, km: 0, minutes: railMinutes, coords: [[stationFrom.lat, stationFrom.lon], [stationTo.lat, stationTo.lon]] },
          { type: 'auto', from: stationTo.id, to: to.id, km: second.km, minutes: second.minutes, coords: second.coords, source: second.source },
        ],
        source: 'train',
      }
    },

    estimateTrainRoute(from, to) {
      const stationFrom = this.trainFromPoint
      const stationTo = this.trainToPoint
      if (!stationFrom || !stationTo) return null
      const first = this.normalizeLeg(this.estimateRouteOrZero(from, stationFrom), from)
      const second = this.normalizeLeg(this.estimateRouteOrZero(stationTo, to), stationTo)
      return this.trainResult(from, to, stationFrom, stationTo, first, second)
    },

    estimateRouteForMode(from, to, mode) {
      if (mode === 'train') return this.estimateTrainRoute(from, to)
      if (mode === 'bypass') return this.estimateRoute(from, to, this.crossingCorridorPoints)
      return this.estimateRoute(from, to)
    },

    async loadAutoRoute(from, to, via = null, mode = 'direct') {
      if (!from || !to) return null
      if (from.id === to.id) {
        return { km: 0, rawMinutes: 0, coords: [[from.lat, from.lon], [from.lat, from.lon]], source: 'zero', mode }
      }
      // Яндекс (нужен apiKey) → публичный OSRM (5с) → null, вызывающий оставит fallback
      let result = await this.routeFromYandex(from, to, via)
      if (!result) result = await this.routeFromOsrm(from, to, via)
      if (result) result.mode = mode
      return result
    },

    async loadTrainRoute(from, to) {
      const stationFrom = this.trainFromPoint
      const stationTo = this.trainToPoint
      if (!stationFrom || !stationTo) return null
      const [firstResult, secondResult] = await Promise.all([
        this.loadAutoRoute(from, stationFrom, null, 'train'),
        this.loadAutoRoute(stationTo, to, null, 'train'),
      ])
      const first = this.normalizeLeg(firstResult || this.estimateRouteOrZero(from, stationFrom), from)
      const second = this.normalizeLeg(secondResult || this.estimateRouteOrZero(stationTo, to), stationTo)
      return this.trainResult(from, to, stationFrom, stationTo, first, second, Boolean(firstResult && secondResult))
    },

    async loadRoute() {
      const revision = ++routeRevision
      const from = this.fromPoint
      const to = this.toPoint

      if (!from || !to || from.id === to.id) {
        this.geo = null
        this.routeLoading = false
        this.refreshMap()
        return
      }

      const mode = this.activeCrossingMode
      const key = `${from.id}|${to.id}`
      const cacheKey = `${key}|${mode}`

      if (routeCache.has(cacheKey)) {
        this.geo = routeCache.get(cacheKey)
        this.routeLoading = false
        this.refreshMap()
        return
      }

      if (this.geo && this.geo.key === key && (this.geo.mode || 'direct') === mode) {
        const resolved = mode === 'train'
          ? Boolean(this.geo.exact)
          : Boolean(this.geo.source) && !['override', 'haversine', 'bypass', 'train'].includes(this.geo.source)
        if (resolved) {
          this.routeLoading = false
          this.refreshMap()
          return
        }
      }

      // Сразу показываем км из override/оценки, линию А→Б; геометрию дорог дотягиваем фоном.
      const fallback = this.estimateRouteForMode(from, to, mode)
      if (fallback) {
        fallback.key = key
        fallback.mode = mode
        this.geo = fallback
        this.refreshMap()
      }

      this.routeLoading = true
      try {
        let result = null
        if (mode === 'train') result = await this.loadTrainRoute(from, to)
        else if (mode === 'bypass') result = await this.loadAutoRoute(from, to, this.crossingCorridorPoints, 'bypass')
        else result = await this.loadAutoRoute(from, to, null, 'direct')
        if (revision !== routeRevision) return

        if (result) {
          result.key = key
          result.mode = mode
          routeCache.set(cacheKey, result)
          this.geo = result
        } else if (fallback) {
          routeCache.set(cacheKey, fallback)
          this.geo = fallback
        } else {
          this.geo = null
        }
      } finally {
        if (revision === routeRevision) {
          this.routeLoading = false
          this.refreshMap()
        }
      }
    },

    /* ---------- data helpers ---------- */

    findPoint(value) {
      const needle = this.normalize(value)
      if (!needle) return null
      const names = this.points.filter((p) => this.normalize(p.name) === needle)
      if (names.length) return names.length === 1 ? names[0] : null
      const aliases = this.points.filter((p) => (p.alias || []).some((a) => this.normalize(a) === needle))
      return aliases.length === 1 ? aliases[0] : null
    },

    normalize(value) {
      return String(value || '')
        .toLowerCase()
        .replace(/ё/g, 'е')
        .trim()
    },

    get defaultPointList() {
      return this.points
    },

    searchPoints(query) {
      const q = this.normalize(query)
      if (!q) return this.defaultPointList

      const scored = []
      for (const point of this.points) {
        const name = this.normalize(point.name)
        const city = this.normalize(point.city)
        const aliases = (point.alias || []).map((a) => this.normalize(a))

        let score = -1
        if (name.startsWith(q)) score = 0
        else if (city.startsWith(q)) score = 1
        else if (name.includes(q)) score = 2
        else if (city.includes(q)) score = 3
        else if (aliases.some((a) => a.includes(q))) score = 4

        if (score >= 0) scored.push({ point, score })
      }

      return scored
        .sort((a, b) => a.score - b.score || a.point.name.localeCompare(b.point.name))
        .map((item) => item.point)
    },

    listFor(which) {
      return this.searchPoints(this.listState[which].query)
    },

    openList(which) {
      const other = which === 'from' ? 'to' : 'from'
      this.listState[other].open = false
      this.listState[other].index = -1
      const state = this.listState[which]
      state.query = ''
      state.index = -1
      state.open = true
    },

    closeList(which) {
      const state = this.listState[which]
      state.open = false
      state.index = -1
    },

    onFieldFocus(which, event) {
      this.openList(which)
      // выделяем текст: чтобы набирать новое название, не стирая старое руками
      const input = event.target
      if (input.value) {
        requestAnimationFrame(() => input.select())
      }
    },

    onFieldClick(which) {
      // после Esc поле остаётся в фокусе, поэтому focus уже не сработает — открываем по клику
      if (this.listState[which].open) return
      this.openList(which)
    },

    onFieldInput(which, event) {
      const value = event.target.value
      this[which + 'Id'] = ''
      this[which + 'Name'] = value
      const state = this.listState[which]
      state.query = value
      state.index = -1
      state.open = true
    },

    onFieldKeydown(which, event) {
      const state = this.listState[which]
      const items = this.listFor(which)

      if (event.key === 'ArrowDown') {
        event.preventDefault()
        state.open = true
        state.index = Math.min(state.index + 1, items.length - 1)
      } else if (event.key === 'ArrowUp') {
        event.preventDefault()
        state.index = Math.max(state.index - 1, 0)
      } else if (event.key === 'Enter') {
        if (state.open && state.index >= 0 && items[state.index]) {
          event.preventDefault()
          this.pickPoint(which, items[state.index])
        }
      } else if (event.key === 'Escape') {
        this.closeList(which)
      } else if (event.key === 'Tab') {
        this.closeList(which)
      }
    },

    pickPoint(which, point) {
      this[which + 'Id'] = point.id
      this[which + 'Name'] = point.name
      this.closeList(which)
    },

    isPicked(which, point) {
      const value = which === 'from' ? this.fromPoint : this.toPoint
      return value ? value.id === point.id : false
    },

    pointLabel(point) {
      if (!point) return ''
      const city = String(point.city || '').trim()
      return city && city !== point.name ? city : ''
    },

    seatsLabel(n) {
      return `${n} ${plural(n, [copyText('ui_seat_one'), copyText('ui_seat_few'), copyText('ui_seat_many')])}`
    },

    bagsLabel(n) {
      return `${n} ${plural(n, [copyText('ui_bag_one'), copyText('ui_bag_few'), copyText('ui_bag_many')])}`
    },

    money,

    kmBetween(fromId, toId) {
      const a = this.points.find((p) => p.id === fromId)
      const b = this.points.find((p) => p.id === toId)
      return estimateKm(a, b, overrides, this.calc)
    },

    get railFromPoint() {
      return this.points.find((p) => p.id === this.crossing.railFrom) || null
    },

    get railToPoint() {
      return this.points.find((p) => p.id === this.crossing.railTo) || null
    },

    get crossingViaPoint() {
      return this.points.find((p) => p.id === this.crossing.via) || null
    },

    get crossingCorridorPoints() {
      return this.corridorFor(this.fromPoint)
    },

    corridorFor(point) {
      const list = this.crossing.corridor.length
        ? this.crossing.corridor
        : (this.crossingViaPoint ? [{ name: this.crossingViaPoint.name, lat: this.crossingViaPoint.lat, lon: this.crossingViaPoint.lon }] : [])
      return isMainlandPoint(point) ? [...list].reverse() : list
    },

    get trainFromPoint() {
      if (!this.isCrossRegion) return null
      return isMainlandPoint(this.fromPoint) ? this.railToPoint : this.railFromPoint
    },

    get trainToPoint() {
      if (!this.isCrossRegion) return null
      return isMainlandPoint(this.fromPoint) ? this.railFromPoint : this.railToPoint
    },

    get crossingAvailable() {
      return Boolean(this.crossing.enabled && this.crossingCorridorPoints.length)
    },

    get trainAvailable() {
      return Boolean(this.crossingAvailable && this.railFromPoint && this.railToPoint)
    },

    get isCrossRegion() {
      return this.crossingAvailable && isCrossRegionRoute(this.fromPoint, this.toPoint)
    },

    get activeCrossingMode() {
      if (!this.isCrossRegion) return 'direct'
      return this.crossingMode === 'train' && this.trainAvailable ? 'train' : 'bypass'
    },

    get crossingModeLabel() {
      return this.activeCrossingMode === 'train' ? copyText('ui_cross_train') : copyText('ui_cross_bypass')
    },

    get crossingModeShort() {
      return this.activeCrossingMode === 'train' ? copyText('ui_cross_train_short') : copyText('ui_cross_bypass_short')
    },

    pointName(id) {
      const point = this.points.find((p) => p.id === id)
      return point ? point.name : id
    },

    get fromPoint() {
      return this.resolvePoint(this.fromId, this.fromName)
    },

    get toPoint() {
      return this.resolvePoint(this.toId, this.toName)
    },

    resolvePoint(id, name) {
      return this.points.find((p) => p.id === id && p.name === name) || this.findPoint(name)
    },

    get routeInfo() {
      const from = this.fromPoint
      const to = this.toPoint
      if (!from || !to || from.id === to.id) return null

      const key = `${from.id}|${to.id}`
      const mode = this.activeCrossingMode
      const geo = this.geo && this.geo.key === key && (this.geo.mode || 'direct') === mode ? this.geo : null
      const step = this.calc.time_round
      const roundMinutes = (raw) => Math.max(step, Math.round(raw / step) * step)

      if (geo && Number.isFinite(geo.km)) {
        if (mode === 'train' && Array.isArray(geo.legs)) {
          const raw = Number.isFinite(geo.rawMinutes)
            ? geo.rawMinutes
            : estimateMinutes(geo.km, this.calc) + this.crossing.railMinutes + this.crossing.transferMinutes
          const minutes = roundMinutes(raw)
          return { km: geo.km, minutes, duration: formatDuration(minutes, { hour: copyText('ui_hour'), minute: copyText('ui_min') }), exact: Boolean(geo.exact), source: 'train', mode: 'train', legs: geo.legs }
        }
        if (mode === 'bypass') {
          const raw = Number.isFinite(geo.rawMinutes) ? geo.rawMinutes : estimateMinutes(geo.km, this.calc)
          const minutes = roundMinutes(raw)
          return { km: geo.km, minutes, duration: formatDuration(minutes, { hour: copyText('ui_hour'), minute: copyText('ui_min') }), exact: Boolean(geo.rawMinutes), source: geo.source || 'bypass', mode: 'bypass' }
        }
        if (Number.isFinite(geo.rawMinutes)) {
          const minutes = roundMinutes(geo.rawMinutes)
          return { km: geo.km, minutes, duration: formatDuration(minutes, { hour: copyText('ui_hour'), minute: copyText('ui_min') }), exact: true, source: geo.source, mode: 'direct' }
        }
      }

      if (mode === 'train') {
        const fallback = this.estimateTrainRoute(from, to)
        if (fallback) {
          return { km: fallback.km, minutes: fallback.minutes, duration: formatDuration(fallback.minutes, { hour: copyText('ui_hour'), minute: copyText('ui_min') }), exact: false, source: 'train', mode: 'train', legs: fallback.legs }
        }
      }
      if (mode === 'bypass') {
        const fallback = this.estimateRoute(from, to, this.crossingCorridorPoints)
        if (fallback) {
          return { km: fallback.km, minutes: fallback.minutes, duration: formatDuration(fallback.minutes, { hour: copyText('ui_hour'), minute: copyText('ui_min') }), exact: false, source: 'bypass', mode: 'bypass' }
        }
      }

      const km = estimateKm(from, to, overrides, this.calc)
      const minutes = estimateMinutes(km, this.calc)
      return { km, minutes, duration: formatDuration(minutes, { hour: copyText('ui_hour'), minute: copyText('ui_min') }), exact: false, source: overrides[`${from.id}|${to.id}`] != null ? 'override' : 'haversine', mode: 'direct' }
    },

    get routeKmLabel() {
      const km = this.routeInfo?.km
      if (!Number.isFinite(km)) return ''
      return this.activeCrossingMode === 'train' ? `${km}${copyText('ui_auto_km')}` : `${km}${copyText('ui_km')}`
    },

    get durationLabel() {
      return this.routeInfo ? this.routeInfo.duration : ''
    },

    get today() {
      return todayISO()
    },

    get dateLabel() {
      return formatDate(this.date)
    },

    get selectedTariff() {
      return this.tariffs.find((t) => t.id === this.tariffId) || this.tariffs[0]
    },

    priceFor(tariff) {
      return this.breakdownFor(tariff)?.total ?? null
    },

    /** Own ₽/км saved for this route and tariff in «Маршруты», if any. */
    routePerKmFor(tariff, fromId, toId) {
      if (!tariff || !fromId || !toId) return undefined
      return routePrices[`${fromId}|${toId}|${tariff.id}`]
    },

    routePerKm(tariff) {
      const from = this.fromPoint
      const to = this.toPoint
      if (!tariff || !from || !to) return undefined
      return this.routePerKmFor(tariff, from.id, to.id)
    },

    breakdownFor(tariff) {
      const info = this.routeInfo
      if (!info) return null
      const fixedPrice = fixedPrices[`${this.fromPoint.id}|${this.toPoint.id}|${tariff?.id}`]
      const options = { roundTrip: this.roundTrip, extraStop: this.extraStop, childSeat: this.childSeat, fixedPrice }
      if (fixedPrice !== undefined) return priceBreakdown(tariff, info.km, options, this.calc)
      if (info.mode === 'train' && Array.isArray(info.legs)) {
        const autoLegs = info.legs
          .filter((leg) => leg.type === 'auto' && leg.km > 0)
          .map((leg) => ({ from: leg.from, to: leg.to, km: leg.km, perKm: this.routePerKmFor(tariff, leg.from, leg.to) }))
        return priceBreakdownLegs(tariff, autoLegs, options, this.calc)
      }
      return priceBreakdown(tariff, info.km, {
        ...options,
        perKm: this.routePerKm(tariff),
      }, this.calc)
    },

    get trainPriceParts() {
      if (this.activeCrossingMode !== 'train') return []
      return this.breakdownFor(this.selectedTariff)?.parts || []
    },

    get labBreakdown() {
      return this.breakdownFor(this.selectedTariff)
    },

    get labDistanceSource() {
      const labels = { yandex: copyText('ui_provider_yandex'), osrm: copyText('ui_provider_osrm'), override: copyText('ui_manual_route'), haversine: copyText('ui_estimated_route'), bypass: copyText('ui_cross_bypass_short'), train: copyText('ui_train_route') }
      return labels[this.routeInfo?.source] || copyText('ui_route_unselected')
    },

    get tariffOptions() {
      return this.tariffs.map((t) => ({
        ...t,
        price: this.priceFor(t),
        fits: this.passengers <= t.seats,
      }))
    },

    get total() {
      return this.priceFor(this.selectedTariff)
    },

    get totalLabel() {
      if (!this.routeInfo) return '—'
      if (this.breakdownFor(this.selectedTariff)?.onRequest) return copyText('ui_on_request')
      return this.total ? money(this.total) : '—'
    },

    get canBook() {
      if (this.labMode || this.routeLoading || !this.routeInfo || !this.selectedTariff) return false
      if (this.breakdownFor(this.selectedTariff)?.onRequest) return true
      return Boolean(this.total) && this.passengers <= this.selectedTariff.seats
    },

    get quickRoutes() {
      const list = Array.isArray(this.routes.quick) ? this.routes.quick : []
      return this.buildRouteCards(list)
    },

    get popularRoutes() {
      return this.buildRouteCards(this.routes.popular || [])
    },

    buildRouteCards(list) {
      const economy = this.tariffs.find((t) => t.id === this.routes.tariff) || this.tariffs[0]
      if (!economy) return []
      return list
        .map((r) => {
          const from = this.points.find((p) => p.id === r.from)
          const to = this.points.find((p) => p.id === r.to)
          if (!from || !to) return null
          const cross = this.crossingAvailable && isCrossRegionRoute(from, to)
          const route = cross ? this.estimateRoute(from, to, this.corridorFor(from)) : this.estimateRoute(from, to)
          const km = route?.km
          if (!km) return null
          const minutes = route.minutes ?? estimateMinutes(km, this.calc)
          const key = `${from.id}|${to.id}|${economy.id}`
          const price = priceBreakdown(economy, km, { perKm: routePrices[key], fixedPrice: fixedPrices[key] }, this.calc).total
          return { from, to, km, duration: formatDuration(minutes, { hour: copyText('ui_hour'), minute: copyText('ui_min') }), price, tariffName: economy.name }
        })
        .filter(Boolean)
    },

    /* ---------- calculator actions ---------- */

    setRoute(fromId, toId) {
      const from = this.points.find((p) => p.id === fromId)
      const to = this.points.find((p) => p.id === toId)
      if (from) this.pickPoint('from', from)
      if (to) this.pickPoint('to', to)
      this.scrollToCalculator()
    },

    swap() {
      const from = this.fromName
      const fromId = this.fromId
      this.fromName = this.toName
      this.toName = from
      this.fromId = this.toId
      this.toId = fromId
    },

    get maxPassengers() {
      return Math.max(1, ...this.tariffs.map((tariff) => Number(tariff.seats) || 0))
    },

    stepPax(delta) {
      const next = Math.min(this.maxPassengers, Math.max(1, this.passengers + delta))
      this.passengers = next
      const current = this.selectedTariff
      if (current && current.seats < next) {
        const fit =
          this.tariffs
            .filter((t) => t.seats >= next && !t.onRequest)
            .sort((a, b) => a.minPrice - b.minPrice)[0] ||
          this.tariffs.filter((t) => t.seats >= next).sort((a, b) => a.seats - b.seats)[0]
        if (fit) this.tariffId = fit.id
      }
    },

    selectTariff(tariff) {
      if (!tariff.fits) return
      this.tariffId = tariff.id
    },

    chooseTariff(id) {
      const tariff = this.tariffs.find((t) => t.id === id)
      if (!tariff) return
      this.tariffId = tariff.id
      this.scrollToCalculator()
    },

    scrollToCalculator() {
      const target = document.getElementById('calculator')
      if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' })
    },

    /* ---------- booking ---------- */

    openBooking() {
      if (!this.canBook) return
      this.errors = {}
      this.submitError = ''
      this.bookingOpen = true
      this.successOpen = false
      document.body.style.overflow = 'hidden'
      this.$nextTick(() => this.$refs.nameInput && this.$refs.nameInput.focus())
    },

    closeBooking() {
      this.bookingOpen = false
      if (!this.successOpen) document.body.style.overflow = ''
    },

    closeSuccess() {
      this.successOpen = false
      document.body.style.overflow = ''
    },

    closeAll() {
      if (this.bookingOpen) {
        this.closeBooking()
      } else if (this.successOpen) {
        this.closeSuccess()
      } else {
        this.mobileOpen = false
      }
    },

    get errorsList() {
      return Object.values(this.errors)
    },

    validateBooking() {
      const errors = {}
      if (this.name.trim().length < 2) errors.name = copyText('ui_error_name')
      if (this.phone.replace(/\D/g, '').length !== 11) errors.phone = copyText('ui_error_phone')
      if (!this.consent) errors.consent = copyText('ui_error_consent')
      if (!this.date) errors.date = copyText('ui_error_date')
      if (!this.time) {
        errors.time = copyText('ui_error_time')
      } else if (this.date === todayISO()) {
        const [h, m] = this.time.split(':').map(Number)
        const now = new Date()
        if (h * 60 + m <= now.getHours() * 60 + now.getMinutes() + 30) {
          errors.time = copyText('ui_error_time_min')
        }
      }
      this.errors = errors
      return Object.keys(errors).length === 0
    },

    async submitBooking() {
      if (!this.canBook || this.submitting) return
      if (!this.validateBooking() || !this.selectedTariff || !this.fromPoint || !this.toPoint) return

      const order = this.buildOrder(this.selectedTariff)
      this.submitting = true
      this.submitError = ''
      try {
        const result = await this.sendOrder(order)
        if (result.delivered) {
          order.delivered = true
          if (result.number) order.id = result.number
          if (result.totalLabel) order.price = result.totalLabel
        }
        this.saveOrder(order)
        this.order = order
        this.bookingOpen = false
        this.successOpen = true
        this.copied = false
      } catch (error) {
        this.submitError = error?.message || copyText('ui_error_submit')
        if (error?.fieldErrors && typeof error.fieldErrors === 'object') {
          this.errors = { ...this.errors, ...error.fieldErrors }
        }
      } finally {
        this.submitting = false
      }
    },

    orderAutoLegs(info) {
      return info?.mode === 'train' && Array.isArray(info.legs)
        ? info.legs.filter((leg) => leg.type === 'auto').map(({ from, to, km, source }) => ({ from, to, km, source }))
        : []
    },

    buildOrder(tariff) {
      const isRequest = Boolean(this.breakdownFor(tariff)?.onRequest)
      const info = this.routeInfo
      return {
        id: `PT-${Math.random().toString(36).slice(2, 7).toUpperCase()}`,
        delivered: false,
        from: this.fromPoint.name,
        to: this.toPoint.name,
        fromSlug: this.fromPoint.id,
        toSlug: this.toPoint.id,
        date: this.date,
        time: this.time,
        passengers: this.passengers,
        roundTrip: this.roundTrip,
        childSeat: this.childSeat,
        extraStop: this.extraStop,
        tariff: tariff.name,
        tariffSlug: tariff.id,
        cars: tariff.cars,
        km: info ? info.km : null,
        distanceSource: info?.source || '',
        minutes: info ? info.minutes : null,
        crossing: this.isCrossRegion ? this.activeCrossingMode : '',
        crossingLabel: this.isCrossRegion ? this.crossingModeLabel : '',
        legs: this.orderAutoLegs(info),
        clientTotal: isRequest ? null : this.total,
        price: isRequest ? copyText('ui_price_lower') : money(this.total),
        name: this.name.trim(),
        phone: this.phone,
        comment: this.comment.trim(),
      }
    },

    orderPayload(order) {
      return {
        name: order.name,
        phone: order.phone,
        comment: order.comment,
        from: order.fromSlug,
        to: order.toSlug,
        tariff: order.tariffSlug,
        date: order.date,
        time: order.time,
        passengers: order.passengers,
        round_trip: order.roundTrip,
        extra_stop: order.extraStop,
        child_seat: order.childSeat,
        distance_km: order.km,
        distance_source: order.distanceSource,
        duration_minutes: order.minutes,
        total: order.clientTotal,
        crossing_mode: order.crossing,
        legs: order.legs,
        consent: this.consent,
        company: this.company,
      }
    },

    /**
     * Sends the order to WordPress. A missing backend (static build, unavailable
     * API) returns a non-delivered result so the dialog falls back to the
     * messenger flow; a server error with a Russian message is rethrown.
     */
    async sendOrder(order) {
      const base = typeof window !== 'undefined' && typeof window.ptApiBase === 'string'
        ? window.ptApiBase.replace(/\/+$/, '')
        : ''
      const endpoint = /\/wp-json$/.test(base) ? `${base}/pt/v1/order` : `${base}/wp-json/pt/v1/order`

      let response
      try {
        response = await fetch(endpoint, {
          method: 'POST',
          headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
          body: JSON.stringify(this.orderPayload(order)),
        })
      } catch (error) {
        return { delivered: false }
      }

      if (response.status === 404 || response.status === 405) return { delivered: false }

      let data = null
      try {
        data = await response.json()
      } catch (error) {
        data = null
      }

      // Static hosting may answer with an HTML page and a success status.
      if (!data && response.ok) return { delivered: false }

      if (response.status === 201) {
        return { delivered: true, number: data?.number, totalLabel: data?.total_label }
      }

      const message = typeof data?.message === 'string' && data.message.trim()
        ? data.message
        : copyText('ui_error_submit')
      const error = new Error(message)
      error.fieldErrors = data?.data?.errors && typeof data.data.errors === 'object' ? data.data.errors : {}
      throw error
    },

    saveOrder(order) {
      try {
        const raw = localStorage.getItem(ORDERS_KEY)
        const list = raw ? JSON.parse(raw) : []
        list.unshift({ ...order, createdAt: new Date().toISOString() })
        localStorage.setItem(ORDERS_KEY, JSON.stringify(list.slice(0, 100)))
      } catch (error) {
        // приватный режим или переполнение хранилища — заявка остаётся в памяти
      }
    },

    startNewOrder() {
      this.closeSuccess()
      this.order = null
      this.name = ''
      this.phone = ''
      this.comment = ''
      this.consent = false
      this.company = ''
      this.submitError = ''
      this.errors = {}
    },

    get orderSummary() {
      if (!this.order) return ''
      return [
        `${copyText('msg_route')}: ${this.order.from} → ${this.order.to}`,
        this.order.crossingLabel ? `${copyText('msg_crossing')}: ${this.order.crossingLabel}` : '',
        `${copyText('msg_datetime')}: ${formatDate(this.order.date)}, ${this.order.time}`,
        `${copyText('msg_passengers')}: ${this.order.passengers}`,
        `${copyText('msg_tariff')}: ${this.order.tariff}`,
        `${copyText('msg_price')}: ${this.order.price}`,
        this.order.roundTrip ? copyText('msg_return') : '',
        this.order.childSeat ? copyText('msg_seat') : '',
        this.order.extraStop ? copyText('msg_stop') : '',
      ]
        .filter(Boolean)
        .join('\n')
    },

    get orderText() {
      if (!this.order) return ''
      return [
        `${copyText('msg_order')} ${this.order.id} — ${this.site.brand}`,
        this.orderSummary,
        `${copyText('msg_name')}: ${this.order.name}`,
        `${copyText('msg_phone')}: ${this.order.phone}`,
        this.order.comment ? `${copyText('msg_comment')}: ${this.order.comment}` : '',
        '',
        copyText('msg_payment'),
      ]
        .filter(Boolean)
        .join('\n')
    },

    get maxHref() {
      return this.site.max || ''
    },

    get tgHref() {
      return `https://t.me/share/url?url=${encodeURIComponent(globalThis.location?.origin || '')}&text=${encodeURIComponent(this.orderText)}`
    },

    get mailHref() {
      if (!this.site.email) return ''
      const subject = this.order ? `${copyText('msg_order')} ${this.order.id} — ${copyText('msg_transfer')}` : copyText('msg_order_subject')
      return `mailto:${this.site.email}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(this.orderText)}`
    },

    async copyOrder() {
      const text = this.orderText
      try {
        await navigator.clipboard.writeText(text)
      } catch (error) {
        const area = document.createElement('textarea')
        area.value = text
        area.style.position = 'fixed'
        area.style.opacity = '0'
        document.body.appendChild(area)
        area.select()
        document.execCommand('copy')
        area.remove()
      }
      this.copied = true
      window.setTimeout(() => {
        this.copied = false
      }, 2500)
    },

    /* ---------- inputs ---------- */

    onPhoneInput(event) {
      let digits = event.target.value.replace(/\D/g, '')
      if (!digits) {
        this.phone = ''
        return
      }
      if (digits[0] === '8') digits = `7${digits.slice(1)}`
      if (digits[0] !== '7') digits = `7${digits}`
      digits = digits.slice(0, 11)

      let out = '+7'
      if (digits.length > 1) out += ` (${digits.slice(1, 4)}`
      if (digits.length >= 4) out += `) ${digits.slice(4, 7)}`
      if (digits.length >= 7) out += `-${digits.slice(7, 9)}`
      if (digits.length >= 9) out += `-${digits.slice(9, 11)}`

      this.phone = out
      event.target.value = out
    },
  }
}

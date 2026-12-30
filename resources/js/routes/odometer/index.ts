import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\OdometerReadingController::store
 * @see app/Http/Controllers/OdometerReadingController.php:12
 * @route '/vehicles/{vehicle}/odometer'
 */
export const store = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/vehicles/{vehicle}/odometer',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\OdometerReadingController::store
 * @see app/Http/Controllers/OdometerReadingController.php:12
 * @route '/vehicles/{vehicle}/odometer'
 */
store.url = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { vehicle: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { vehicle: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    vehicle: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        vehicle: typeof args.vehicle === 'object'
                ? args.vehicle.id
                : args.vehicle,
                }

    return store.definition.url
            .replace('{vehicle}', parsedArgs.vehicle.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\OdometerReadingController::store
 * @see app/Http/Controllers/OdometerReadingController.php:12
 * @route '/vehicles/{vehicle}/odometer'
 */
store.post = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\OdometerReadingController::store
 * @see app/Http/Controllers/OdometerReadingController.php:12
 * @route '/vehicles/{vehicle}/odometer'
 */
    const storeForm = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: store.url(args, options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\OdometerReadingController::store
 * @see app/Http/Controllers/OdometerReadingController.php:12
 * @route '/vehicles/{vehicle}/odometer'
 */
        storeForm.post = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: store.url(args, options),
            method: 'post',
        })
    
    store.form = storeForm
/**
* @see \App\Http\Controllers\OdometerReadingController::importMethod
 * @see app/Http/Controllers/OdometerReadingController.php:31
 * @route '/vehicles/{vehicle}/odometer/import'
 */
export const importMethod = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: importMethod.url(args, options),
    method: 'post',
})

importMethod.definition = {
    methods: ["post"],
    url: '/vehicles/{vehicle}/odometer/import',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\OdometerReadingController::importMethod
 * @see app/Http/Controllers/OdometerReadingController.php:31
 * @route '/vehicles/{vehicle}/odometer/import'
 */
importMethod.url = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { vehicle: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { vehicle: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    vehicle: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        vehicle: typeof args.vehicle === 'object'
                ? args.vehicle.id
                : args.vehicle,
                }

    return importMethod.definition.url
            .replace('{vehicle}', parsedArgs.vehicle.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\OdometerReadingController::importMethod
 * @see app/Http/Controllers/OdometerReadingController.php:31
 * @route '/vehicles/{vehicle}/odometer/import'
 */
importMethod.post = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: importMethod.url(args, options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\OdometerReadingController::importMethod
 * @see app/Http/Controllers/OdometerReadingController.php:31
 * @route '/vehicles/{vehicle}/odometer/import'
 */
    const importMethodForm = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: importMethod.url(args, options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\OdometerReadingController::importMethod
 * @see app/Http/Controllers/OdometerReadingController.php:31
 * @route '/vehicles/{vehicle}/odometer/import'
 */
        importMethodForm.post = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: importMethod.url(args, options),
            method: 'post',
        })
    
    importMethod.form = importMethodForm
/**
* @see \App\Http\Controllers\OdometerReadingController::destroy
 * @see app/Http/Controllers/OdometerReadingController.php:63
 * @route '/odometer/{reading}'
 */
export const destroy = (args: { reading: number | { id: number } } | [reading: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/odometer/{reading}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\OdometerReadingController::destroy
 * @see app/Http/Controllers/OdometerReadingController.php:63
 * @route '/odometer/{reading}'
 */
destroy.url = (args: { reading: number | { id: number } } | [reading: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { reading: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { reading: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    reading: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        reading: typeof args.reading === 'object'
                ? args.reading.id
                : args.reading,
                }

    return destroy.definition.url
            .replace('{reading}', parsedArgs.reading.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\OdometerReadingController::destroy
 * @see app/Http/Controllers/OdometerReadingController.php:63
 * @route '/odometer/{reading}'
 */
destroy.delete = (args: { reading: number | { id: number } } | [reading: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

    /**
* @see \App\Http\Controllers\OdometerReadingController::destroy
 * @see app/Http/Controllers/OdometerReadingController.php:63
 * @route '/odometer/{reading}'
 */
    const destroyForm = (args: { reading: number | { id: number } } | [reading: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: destroy.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'DELETE',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\OdometerReadingController::destroy
 * @see app/Http/Controllers/OdometerReadingController.php:63
 * @route '/odometer/{reading}'
 */
        destroyForm.delete = (args: { reading: number | { id: number } } | [reading: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: destroy.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    destroy.form = destroyForm
const odometer = {
    store: Object.assign(store, store),
import: Object.assign(importMethod, importMethod),
destroy: Object.assign(destroy, destroy),
}

export default odometer
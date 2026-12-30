import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\ServiceEventController::create
 * @see app/Http/Controllers/ServiceEventController.php:23
 * @route '/vehicles/{vehicle}/service-events/create'
 */
export const create = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(args, options),
    method: 'get',
})

create.definition = {
    methods: ["get","head"],
    url: '/vehicles/{vehicle}/service-events/create',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ServiceEventController::create
 * @see app/Http/Controllers/ServiceEventController.php:23
 * @route '/vehicles/{vehicle}/service-events/create'
 */
create.url = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return create.definition.url
            .replace('{vehicle}', parsedArgs.vehicle.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ServiceEventController::create
 * @see app/Http/Controllers/ServiceEventController.php:23
 * @route '/vehicles/{vehicle}/service-events/create'
 */
create.get = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(args, options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\ServiceEventController::create
 * @see app/Http/Controllers/ServiceEventController.php:23
 * @route '/vehicles/{vehicle}/service-events/create'
 */
create.head = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: create.url(args, options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\ServiceEventController::create
 * @see app/Http/Controllers/ServiceEventController.php:23
 * @route '/vehicles/{vehicle}/service-events/create'
 */
    const createForm = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: create.url(args, options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\ServiceEventController::create
 * @see app/Http/Controllers/ServiceEventController.php:23
 * @route '/vehicles/{vehicle}/service-events/create'
 */
        createForm.get = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: create.url(args, options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\ServiceEventController::create
 * @see app/Http/Controllers/ServiceEventController.php:23
 * @route '/vehicles/{vehicle}/service-events/create'
 */
        createForm.head = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: create.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    create.form = createForm
/**
* @see \App\Http\Controllers\ServiceEventController::store
 * @see app/Http/Controllers/ServiceEventController.php:38
 * @route '/vehicles/{vehicle}/service-events'
 */
export const store = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/vehicles/{vehicle}/service-events',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ServiceEventController::store
 * @see app/Http/Controllers/ServiceEventController.php:38
 * @route '/vehicles/{vehicle}/service-events'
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
* @see \App\Http\Controllers\ServiceEventController::store
 * @see app/Http/Controllers/ServiceEventController.php:38
 * @route '/vehicles/{vehicle}/service-events'
 */
store.post = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\ServiceEventController::store
 * @see app/Http/Controllers/ServiceEventController.php:38
 * @route '/vehicles/{vehicle}/service-events'
 */
    const storeForm = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: store.url(args, options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ServiceEventController::store
 * @see app/Http/Controllers/ServiceEventController.php:38
 * @route '/vehicles/{vehicle}/service-events'
 */
        storeForm.post = (args: { vehicle: number | { id: number } } | [vehicle: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: store.url(args, options),
            method: 'post',
        })
    
    store.form = storeForm
/**
* @see \App\Http\Controllers\ServiceEventController::show
 * @see app/Http/Controllers/ServiceEventController.php:103
 * @route '/service-events/{serviceEvent}'
 */
export const show = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/service-events/{serviceEvent}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ServiceEventController::show
 * @see app/Http/Controllers/ServiceEventController.php:103
 * @route '/service-events/{serviceEvent}'
 */
show.url = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { serviceEvent: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { serviceEvent: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    serviceEvent: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        serviceEvent: typeof args.serviceEvent === 'object'
                ? args.serviceEvent.id
                : args.serviceEvent,
                }

    return show.definition.url
            .replace('{serviceEvent}', parsedArgs.serviceEvent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ServiceEventController::show
 * @see app/Http/Controllers/ServiceEventController.php:103
 * @route '/service-events/{serviceEvent}'
 */
show.get = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\ServiceEventController::show
 * @see app/Http/Controllers/ServiceEventController.php:103
 * @route '/service-events/{serviceEvent}'
 */
show.head = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\ServiceEventController::show
 * @see app/Http/Controllers/ServiceEventController.php:103
 * @route '/service-events/{serviceEvent}'
 */
    const showForm = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: show.url(args, options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\ServiceEventController::show
 * @see app/Http/Controllers/ServiceEventController.php:103
 * @route '/service-events/{serviceEvent}'
 */
        showForm.get = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: show.url(args, options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\ServiceEventController::show
 * @see app/Http/Controllers/ServiceEventController.php:103
 * @route '/service-events/{serviceEvent}'
 */
        showForm.head = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: show.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    show.form = showForm
/**
* @see \App\Http\Controllers\ServiceEventController::edit
 * @see app/Http/Controllers/ServiceEventController.php:159
 * @route '/service-events/{serviceEvent}/edit'
 */
export const edit = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(args, options),
    method: 'get',
})

edit.definition = {
    methods: ["get","head"],
    url: '/service-events/{serviceEvent}/edit',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ServiceEventController::edit
 * @see app/Http/Controllers/ServiceEventController.php:159
 * @route '/service-events/{serviceEvent}/edit'
 */
edit.url = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { serviceEvent: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { serviceEvent: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    serviceEvent: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        serviceEvent: typeof args.serviceEvent === 'object'
                ? args.serviceEvent.id
                : args.serviceEvent,
                }

    return edit.definition.url
            .replace('{serviceEvent}', parsedArgs.serviceEvent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ServiceEventController::edit
 * @see app/Http/Controllers/ServiceEventController.php:159
 * @route '/service-events/{serviceEvent}/edit'
 */
edit.get = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(args, options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\ServiceEventController::edit
 * @see app/Http/Controllers/ServiceEventController.php:159
 * @route '/service-events/{serviceEvent}/edit'
 */
edit.head = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: edit.url(args, options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\ServiceEventController::edit
 * @see app/Http/Controllers/ServiceEventController.php:159
 * @route '/service-events/{serviceEvent}/edit'
 */
    const editForm = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: edit.url(args, options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\ServiceEventController::edit
 * @see app/Http/Controllers/ServiceEventController.php:159
 * @route '/service-events/{serviceEvent}/edit'
 */
        editForm.get = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: edit.url(args, options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\ServiceEventController::edit
 * @see app/Http/Controllers/ServiceEventController.php:159
 * @route '/service-events/{serviceEvent}/edit'
 */
        editForm.head = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: edit.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    edit.form = editForm
/**
* @see \App\Http\Controllers\ServiceEventController::update
 * @see app/Http/Controllers/ServiceEventController.php:177
 * @route '/service-events/{serviceEvent}'
 */
export const update = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/service-events/{serviceEvent}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\ServiceEventController::update
 * @see app/Http/Controllers/ServiceEventController.php:177
 * @route '/service-events/{serviceEvent}'
 */
update.url = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { serviceEvent: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { serviceEvent: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    serviceEvent: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        serviceEvent: typeof args.serviceEvent === 'object'
                ? args.serviceEvent.id
                : args.serviceEvent,
                }

    return update.definition.url
            .replace('{serviceEvent}', parsedArgs.serviceEvent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ServiceEventController::update
 * @see app/Http/Controllers/ServiceEventController.php:177
 * @route '/service-events/{serviceEvent}'
 */
update.put = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

    /**
* @see \App\Http\Controllers\ServiceEventController::update
 * @see app/Http/Controllers/ServiceEventController.php:177
 * @route '/service-events/{serviceEvent}'
 */
    const updateForm = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: update.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'PUT',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ServiceEventController::update
 * @see app/Http/Controllers/ServiceEventController.php:177
 * @route '/service-events/{serviceEvent}'
 */
        updateForm.put = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: update.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'PUT',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    update.form = updateForm
/**
* @see \App\Http\Controllers\ServiceEventController::toggleRecommendation
 * @see app/Http/Controllers/ServiceEventController.php:208
 * @route '/service-events/{serviceEvent}/recommendations'
 */
export const toggleRecommendation = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: toggleRecommendation.url(args, options),
    method: 'patch',
})

toggleRecommendation.definition = {
    methods: ["patch"],
    url: '/service-events/{serviceEvent}/recommendations',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\ServiceEventController::toggleRecommendation
 * @see app/Http/Controllers/ServiceEventController.php:208
 * @route '/service-events/{serviceEvent}/recommendations'
 */
toggleRecommendation.url = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { serviceEvent: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { serviceEvent: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    serviceEvent: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        serviceEvent: typeof args.serviceEvent === 'object'
                ? args.serviceEvent.id
                : args.serviceEvent,
                }

    return toggleRecommendation.definition.url
            .replace('{serviceEvent}', parsedArgs.serviceEvent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ServiceEventController::toggleRecommendation
 * @see app/Http/Controllers/ServiceEventController.php:208
 * @route '/service-events/{serviceEvent}/recommendations'
 */
toggleRecommendation.patch = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: toggleRecommendation.url(args, options),
    method: 'patch',
})

    /**
* @see \App\Http\Controllers\ServiceEventController::toggleRecommendation
 * @see app/Http/Controllers/ServiceEventController.php:208
 * @route '/service-events/{serviceEvent}/recommendations'
 */
    const toggleRecommendationForm = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: toggleRecommendation.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'PATCH',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ServiceEventController::toggleRecommendation
 * @see app/Http/Controllers/ServiceEventController.php:208
 * @route '/service-events/{serviceEvent}/recommendations'
 */
        toggleRecommendationForm.patch = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: toggleRecommendation.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'PATCH',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    toggleRecommendation.form = toggleRecommendationForm
/**
* @see \App\Http\Controllers\ServiceEventController::destroy
 * @see app/Http/Controllers/ServiceEventController.php:217
 * @route '/service-events/{serviceEvent}'
 */
export const destroy = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/service-events/{serviceEvent}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\ServiceEventController::destroy
 * @see app/Http/Controllers/ServiceEventController.php:217
 * @route '/service-events/{serviceEvent}'
 */
destroy.url = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { serviceEvent: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { serviceEvent: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    serviceEvent: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        serviceEvent: typeof args.serviceEvent === 'object'
                ? args.serviceEvent.id
                : args.serviceEvent,
                }

    return destroy.definition.url
            .replace('{serviceEvent}', parsedArgs.serviceEvent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ServiceEventController::destroy
 * @see app/Http/Controllers/ServiceEventController.php:217
 * @route '/service-events/{serviceEvent}'
 */
destroy.delete = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

    /**
* @see \App\Http\Controllers\ServiceEventController::destroy
 * @see app/Http/Controllers/ServiceEventController.php:217
 * @route '/service-events/{serviceEvent}'
 */
    const destroyForm = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: destroy.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'DELETE',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ServiceEventController::destroy
 * @see app/Http/Controllers/ServiceEventController.php:217
 * @route '/service-events/{serviceEvent}'
 */
        destroyForm.delete = (args: { serviceEvent: number | { id: number } } | [serviceEvent: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: destroy.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    destroy.form = destroyForm
const serviceEvents = {
    create: Object.assign(create, create),
store: Object.assign(store, store),
show: Object.assign(show, show),
edit: Object.assign(edit, edit),
update: Object.assign(update, update),
toggleRecommendation: Object.assign(toggleRecommendation, toggleRecommendation),
destroy: Object.assign(destroy, destroy),
}

export default serviceEvents
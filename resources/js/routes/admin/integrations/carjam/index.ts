import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::oauthStart
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:48
 * @route '/admin/integrations/carjam/oauth/start'
 */
export const oauthStart = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: oauthStart.url(options),
    method: 'post',
})

oauthStart.definition = {
    methods: ["post"],
    url: '/admin/integrations/carjam/oauth/start',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::oauthStart
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:48
 * @route '/admin/integrations/carjam/oauth/start'
 */
oauthStart.url = (options?: RouteQueryOptions) => {
    return oauthStart.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::oauthStart
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:48
 * @route '/admin/integrations/carjam/oauth/start'
 */
oauthStart.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: oauthStart.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::oauthStart
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:48
 * @route '/admin/integrations/carjam/oauth/start'
 */
    const oauthStartForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: oauthStart.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::oauthStart
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:48
 * @route '/admin/integrations/carjam/oauth/start'
 */
        oauthStartForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: oauthStart.url(options),
            method: 'post',
        })
    
    oauthStart.form = oauthStartForm
/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::callback
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:68
 * @route '/admin/integrations/carjam/oauth/callback'
 */
export const callback = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})

callback.definition = {
    methods: ["get","head"],
    url: '/admin/integrations/carjam/oauth/callback',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::callback
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:68
 * @route '/admin/integrations/carjam/oauth/callback'
 */
callback.url = (options?: RouteQueryOptions) => {
    return callback.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::callback
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:68
 * @route '/admin/integrations/carjam/oauth/callback'
 */
callback.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::callback
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:68
 * @route '/admin/integrations/carjam/oauth/callback'
 */
callback.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: callback.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::callback
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:68
 * @route '/admin/integrations/carjam/oauth/callback'
 */
    const callbackForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: callback.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::callback
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:68
 * @route '/admin/integrations/carjam/oauth/callback'
 */
        callbackForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: callback.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::callback
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:68
 * @route '/admin/integrations/carjam/oauth/callback'
 */
        callbackForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: callback.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    callback.form = callbackForm
/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::credentials
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:106
 * @route '/admin/integrations/carjam/credentials'
 */
export const credentials = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: credentials.url(options),
    method: 'post',
})

credentials.definition = {
    methods: ["post"],
    url: '/admin/integrations/carjam/credentials',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::credentials
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:106
 * @route '/admin/integrations/carjam/credentials'
 */
credentials.url = (options?: RouteQueryOptions) => {
    return credentials.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::credentials
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:106
 * @route '/admin/integrations/carjam/credentials'
 */
credentials.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: credentials.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::credentials
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:106
 * @route '/admin/integrations/carjam/credentials'
 */
    const credentialsForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: credentials.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::credentials
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:106
 * @route '/admin/integrations/carjam/credentials'
 */
        credentialsForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: credentials.url(options),
            method: 'post',
        })
    
    credentials.form = credentialsForm
/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::test
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:157
 * @route '/admin/integrations/carjam/test'
 */
export const test = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: test.url(options),
    method: 'post',
})

test.definition = {
    methods: ["post"],
    url: '/admin/integrations/carjam/test',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::test
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:157
 * @route '/admin/integrations/carjam/test'
 */
test.url = (options?: RouteQueryOptions) => {
    return test.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::test
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:157
 * @route '/admin/integrations/carjam/test'
 */
test.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: test.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::test
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:157
 * @route '/admin/integrations/carjam/test'
 */
    const testForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: test.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::test
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:157
 * @route '/admin/integrations/carjam/test'
 */
        testForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: test.url(options),
            method: 'post',
        })
    
    test.form = testForm
/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::disconnect
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:164
 * @route '/admin/integrations/carjam'
 */
export const disconnect = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: disconnect.url(options),
    method: 'delete',
})

disconnect.definition = {
    methods: ["delete"],
    url: '/admin/integrations/carjam',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::disconnect
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:164
 * @route '/admin/integrations/carjam'
 */
disconnect.url = (options?: RouteQueryOptions) => {
    return disconnect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::disconnect
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:164
 * @route '/admin/integrations/carjam'
 */
disconnect.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: disconnect.url(options),
    method: 'delete',
})

    /**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::disconnect
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:164
 * @route '/admin/integrations/carjam'
 */
    const disconnectForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: disconnect.url({
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'DELETE',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::disconnect
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:164
 * @route '/admin/integrations/carjam'
 */
        disconnectForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: disconnect.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    disconnect.form = disconnectForm
const carjam = {
    oauthStart: Object.assign(oauthStart, oauthStart),
callback: Object.assign(callback, callback),
credentials: Object.assign(credentials, credentials),
test: Object.assign(test, test),
disconnect: Object.assign(disconnect, disconnect),
}

export default carjam
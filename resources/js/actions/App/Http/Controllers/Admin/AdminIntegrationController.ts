import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::index
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:21
 * @route '/admin/integrations'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/integrations',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::index
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:21
 * @route '/admin/integrations'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::index
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:21
 * @route '/admin/integrations'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::index
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:21
 * @route '/admin/integrations'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::index
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:21
 * @route '/admin/integrations'
 */
    const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: index.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::index
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:21
 * @route '/admin/integrations'
 */
        indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::index
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:21
 * @route '/admin/integrations'
 */
        indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    index.form = indexForm
/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::startOAuth
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:48
 * @route '/admin/integrations/carjam/oauth/start'
 */
export const startOAuth = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: startOAuth.url(options),
    method: 'post',
})

startOAuth.definition = {
    methods: ["post"],
    url: '/admin/integrations/carjam/oauth/start',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::startOAuth
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:48
 * @route '/admin/integrations/carjam/oauth/start'
 */
startOAuth.url = (options?: RouteQueryOptions) => {
    return startOAuth.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::startOAuth
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:48
 * @route '/admin/integrations/carjam/oauth/start'
 */
startOAuth.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: startOAuth.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::startOAuth
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:48
 * @route '/admin/integrations/carjam/oauth/start'
 */
    const startOAuthForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: startOAuth.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::startOAuth
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:48
 * @route '/admin/integrations/carjam/oauth/start'
 */
        startOAuthForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: startOAuth.url(options),
            method: 'post',
        })
    
    startOAuth.form = startOAuthForm
/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::oauthCallback
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:68
 * @route '/admin/integrations/carjam/oauth/callback'
 */
export const oauthCallback = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: oauthCallback.url(options),
    method: 'get',
})

oauthCallback.definition = {
    methods: ["get","head"],
    url: '/admin/integrations/carjam/oauth/callback',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::oauthCallback
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:68
 * @route '/admin/integrations/carjam/oauth/callback'
 */
oauthCallback.url = (options?: RouteQueryOptions) => {
    return oauthCallback.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::oauthCallback
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:68
 * @route '/admin/integrations/carjam/oauth/callback'
 */
oauthCallback.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: oauthCallback.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::oauthCallback
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:68
 * @route '/admin/integrations/carjam/oauth/callback'
 */
oauthCallback.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: oauthCallback.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::oauthCallback
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:68
 * @route '/admin/integrations/carjam/oauth/callback'
 */
    const oauthCallbackForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: oauthCallback.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::oauthCallback
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:68
 * @route '/admin/integrations/carjam/oauth/callback'
 */
        oauthCallbackForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: oauthCallback.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::oauthCallback
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:68
 * @route '/admin/integrations/carjam/oauth/callback'
 */
        oauthCallbackForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: oauthCallback.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    oauthCallback.form = oauthCallbackForm
/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::saveCredentials
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:106
 * @route '/admin/integrations/carjam/credentials'
 */
export const saveCredentials = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveCredentials.url(options),
    method: 'post',
})

saveCredentials.definition = {
    methods: ["post"],
    url: '/admin/integrations/carjam/credentials',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::saveCredentials
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:106
 * @route '/admin/integrations/carjam/credentials'
 */
saveCredentials.url = (options?: RouteQueryOptions) => {
    return saveCredentials.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::saveCredentials
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:106
 * @route '/admin/integrations/carjam/credentials'
 */
saveCredentials.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveCredentials.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::saveCredentials
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:106
 * @route '/admin/integrations/carjam/credentials'
 */
    const saveCredentialsForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: saveCredentials.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Admin\AdminIntegrationController::saveCredentials
 * @see app/Http/Controllers/Admin/AdminIntegrationController.php:106
 * @route '/admin/integrations/carjam/credentials'
 */
        saveCredentialsForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: saveCredentials.url(options),
            method: 'post',
        })
    
    saveCredentials.form = saveCredentialsForm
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
const AdminIntegrationController = { index, startOAuth, oauthCallback, saveCredentials, test, disconnect }

export default AdminIntegrationController

import { createContext, useContext, useState, useEffect } from "react";
import axiosClient from "../api/axios";

const StateContext = createContext({
    user: null,
    token: null,
    loadingUser: false,
    setUser: () => {},
    setToken: () => {},
    logout: () => {},
});

export const ContextProvider = ({ children }) => {

    // Store user information
    const [user, setUser] = useState(null);

    // Get token from localStorage
    const [token, _setToken] = useState(
        localStorage.getItem("ACCESS_TOKEN")
    );

    // Loading user information
    const [loadingUser, setLoadingUser] = useState(false);

    // Save or remove token
    const setToken = (newToken) => {
        _setToken(newToken);

        if (newToken) {
            localStorage.setItem("ACCESS_TOKEN", newToken);
        } else {
            localStorage.removeItem("ACCESS_TOKEN");
            setUser(null);
        }
    };

    // Logout user
    const logout = async () => {
        try {
            if (token) {
                await axiosClient.post("/logout");
            }
        } catch (_) {
            // Clear local state even if API logout fails
        } finally {
            setToken(null);
        }
    };

    // Get logged-in user information from Laravel
    useEffect(() => {

        // If there is no token, user is not logged in
        if (!token) {
            setUser(null);
            setLoadingUser(false);
            return;
        }

        let active = true;

        setLoadingUser(true);

        // Request user information from Laravel API
        axiosClient
            .get("/me")
            .then(({ data }) => {
                if (!active) return;

                // Store user information including role
                setUser(data?.data ?? data);
            })
            .catch(() => {
                if (!active) return;

                // If token is invalid, logout
                setToken(null);
            })
            .finally(() => {
                if (active) {
                    setLoadingUser(false);
                }
            });

        // Cleanup function
        return () => {
            active = false;
        };

    }, [token]);

    return (
        <StateContext.Provider
            value={{
                user,
                token,
                loadingUser,
                setUser,
                setToken,
                logout
            }}
        >
            {children}
        </StateContext.Provider>
    );
};

// Custom hook to use Context
export const useStateContext = () => useContext(StateContext);
